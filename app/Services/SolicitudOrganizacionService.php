<?php

namespace App\Services;

use App\Enums\EstadoSolicitud;
use App\Enums\Rol;
use App\Exceptions\SolicitudDuplicadaException;
use App\Exceptions\SolicitudNoAprobadaException;
use App\Exceptions\SolicitudYaRevisadaException;
use App\Mail\CredencialesOrganizacionMail;
use App\Mail\SolicitudRechazadaMail;
use App\Models\Organizacion;
use App\Models\SolicitudOrganizacion;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Solicitud y aprobación de organizaciones. Ninguno de los modelos usa PerteneceAOrganizacion.
 * La contraseña provisoria en texto plano solo existe en memoria y en el correo.
 */
class SolicitudOrganizacionService
{
    private const LARGO_CONTRASENA = 12;

    /**
     * @param  array{organizacion_nombre: string, solicitante_nombre: string, solicitante_correo: string, solicitante_telefono: string}  $datos
     *
     * @throws SolicitudDuplicadaException
     */
    public function solicitar(array $datos): SolicitudOrganizacion
    {
        $datos['organizacion_nombre'] = $this->normalizarNombre($datos['organizacion_nombre']);
        $datos['solicitante_correo'] = mb_strtolower(trim($datos['solicitante_correo']));
        $datos['solicitante_nombre'] = trim($datos['solicitante_nombre']);
        $datos['solicitante_telefono'] = trim($datos['solicitante_telefono']);

        $pendientes = SolicitudOrganizacion::where('estado', EstadoSolicitud::Pendiente->value);

        if ((clone $pendientes)->whereRaw('LOWER(solicitante_correo) = ?', [$datos['solicitante_correo']])->exists()) {
            throw SolicitudDuplicadaException::correoPendiente();
        }

        if ((clone $pendientes)->whereRaw('LOWER(organizacion_nombre) = ?', [mb_strtolower($datos['organizacion_nombre'])])->exists()) {
            throw SolicitudDuplicadaException::organizacionPendiente();
        }

        $this->comprobarQueNoEsteRegistrada($datos['organizacion_nombre'], $datos['solicitante_correo']);

        // shortcut: dos envíos simultáneos idénticos podrían pasar los controles; si pasa, se rechaza uno al revisar.
        return SolicitudOrganizacion::create($datos);
    }

    /**
     * Crea la organización aprobada y su administrador, y después envía las credenciales.
     *
     * @return array{solicitud: SolicitudOrganizacion, organizacion: Organizacion, administrador: User, correo_enviado: bool}
     *
     * @throws SolicitudYaRevisadaException
     * @throws SolicitudDuplicadaException
     */
    public function aprobar(SolicitudOrganizacion $solicitud, User $revisor): array
    {
        $contrasena = $this->contrasenaProvisoria();

        [$solicitud, $organizacion, $administrador] = DB::transaction(function () use ($solicitud, $revisor, $contrasena) {
            $solicitud = $this->releerPendiente($solicitud);

            // Pudo registrarse otra organización o usuario con esos datos mientras estaba pendiente.
            $this->comprobarQueNoEsteRegistrada($solicitud->organizacion_nombre, $solicitud->solicitante_correo);

            $organizacion = Organizacion::create([
                'nombre' => $solicitud->organizacion_nombre,
                'estado' => 'aprobada',
            ]);

            $administrador = new User([
                'name' => $solicitud->solicitante_nombre,
                'email' => $solicitud->solicitante_correo,
                'password' => Hash::make($contrasena),
                'organizacion_id' => $organizacion->id,
                'rol' => Rol::AdministradorOrganizacion,
            ]);
            $administrador->debe_cambiar_password = true;
            $administrador->save();

            $solicitud->organizacion_creada_id = $organizacion->id;
            $this->marcarRevisada($solicitud, EstadoSolicitud::Aprobada, $revisor);

            return [$solicitud, $organizacion, $administrador];
        });

        $correoEnviado = $this->enviar($administrador->email, new CredencialesOrganizacionMail(
            $organizacion->nombre, $administrador->email, $contrasena,
        ));

        return [
            'solicitud' => $solicitud,
            'organizacion' => $organizacion,
            'administrador' => $administrador,
            'correo_enviado' => $correoEnviado,
        ];
    }

    /**
     * Marca la solicitud rechazada y envía el aviso, sin motivo (RF-02).
     * Devuelve si el correo se envió.
     *
     * @throws SolicitudYaRevisadaException
     */
    public function rechazar(SolicitudOrganizacion $solicitud, User $revisor): bool
    {
        $solicitud = DB::transaction(function () use ($solicitud, $revisor) {
            $solicitud = $this->releerPendiente($solicitud);
            $this->marcarRevisada($solicitud, EstadoSolicitud::Rechazada, $revisor);

            return $solicitud;
        });

        return $this->enviar($solicitud->solicitante_correo, new SolicitudRechazadaMail($solicitud->organizacion_nombre));
    }

    /**
     * Genera una nueva contraseña provisoria para el administrador creado y la reenvía.
     * Devuelve si el correo se envió.
     *
     * @throws SolicitudNoAprobadaException
     */
    public function reenviarCredenciales(SolicitudOrganizacion $solicitud): bool
    {
        $solicitud->refresh();

        if ($solicitud->estado !== EstadoSolicitud::Aprobada) {
            throw new SolicitudNoAprobadaException;
        }

        $administrador = User::where('organizacion_id', $solicitud->organizacion_creada_id)
            ->where('rol', Rol::AdministradorOrganizacion->value)
            ->where('email', $solicitud->solicitante_correo)
            ->firstOrFail();

        $contrasena = $this->contrasenaProvisoria();
        $administrador->password = Hash::make($contrasena);
        $administrador->debe_cambiar_password = true;
        $administrador->save();

        return $this->enviar($administrador->email, new CredencialesOrganizacionMail(
            $solicitud->organizacionCreada->nombre, $administrador->email, $contrasena,
        ));
    }

    private function releerPendiente(SolicitudOrganizacion $solicitud): SolicitudOrganizacion
    {
        $solicitud = SolicitudOrganizacion::whereKey($solicitud->getKey())->lockForUpdate()->firstOrFail();

        if ($solicitud->estado !== EstadoSolicitud::Pendiente) {
            throw new SolicitudYaRevisadaException;
        }

        return $solicitud;
    }

    private function marcarRevisada(SolicitudOrganizacion $solicitud, EstadoSolicitud $estado, User $revisor): void
    {
        $solicitud->estado = $estado;
        $solicitud->revisada_por = $revisor->id;
        $solicitud->revisada_en = now();
        $solicitud->save();
    }

    /**
     * withTrashed: los índices únicos de organizaciones.nombre y users.email incluyen las eliminadas.
     */
    private function comprobarQueNoEsteRegistrada(string $nombre, string $correo): void
    {
        if (Organizacion::withTrashed()->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])->exists()) {
            throw SolicitudDuplicadaException::organizacionExistente();
        }

        if (User::whereRaw('LOWER(email) = ?', [mb_strtolower($correo)])->exists()) {
            throw SolicitudDuplicadaException::correoRegistrado();
        }
    }

    // Sin distinguir espacios sobrantes: se recortan y los internos repetidos quedan en uno.
    private function normalizarNombre(string $nombre): string
    {
        return preg_replace('/\s+/u', ' ', trim($nombre));
    }

    private function contrasenaProvisoria(): string
    {
        return Str::password(self::LARGO_CONTRASENA);
    }

    /**
     * Se llama después de confirmar la transacción: si falla, la revisión se mantiene.
     */
    private function enviar(string $destinatario, Mailable $correo): bool
    {
        try {
            Mail::to($destinatario)->send($correo);

            return true;
        } catch (Throwable $e) {
            // Sin el contenido del correo: incluiría la contraseña provisoria.
            Log::error('No se pudo enviar el correo de solicitud de organización.', [
                'destinatario' => $destinatario,
                'correo' => $correo::class,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
