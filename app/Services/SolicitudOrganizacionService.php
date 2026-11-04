<?php

namespace App\Services;

use App\Enums\AccionBitacora;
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
use App\Services\Concerns\EnviaCredenciales;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Solicitud y aprobación de organizaciones. Ninguno de los modelos usa PerteneceAOrganizacion.
 * La contraseña provisoria en texto plano solo existe en memoria y en el correo.
 */
class SolicitudOrganizacionService
{
    use EnviaCredenciales;

    public function __construct(private BitacoraService $bitacora) {}

    /**
     * @param  array{organizacion_nombre: string, solicitante_nombre: string, solicitante_correo: string, solicitante_telefono: string}  $datos
     *
     * La nota (foto o PDF) es obligatoria: el administrador de plataforma la verifica a mano antes de aprobar.
     *
     * @throws SolicitudDuplicadaException
     */
    public function solicitar(array $datos, UploadedFile $nota): SolicitudOrganizacion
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
        $ruta = $nota->store('notas-solicitudes', 'local');
        if ($ruta === false) {
            throw new RuntimeException('No se pudo guardar la nota.');
        }

        try {
            return DB::transaction(function () use ($datos, $ruta) {
                $solicitud = SolicitudOrganizacion::create([...$datos, 'nota' => $ruta]);

                $this->registrar(AccionBitacora::SolicitudCreada, "Solicitud de organización #{$solicitud->id} recibida", $solicitud);

                return $solicitud;
            });
        } catch (Throwable $e) {
            // La transacción ya se revirtió; el archivo no, así que se borra a mano.
            Storage::disk('local')->delete($ruta);

            throw $e;
        }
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

            // organizacion_id nulo: la aprobación es un evento de plataforma.
            $this->registrar(AccionBitacora::SolicitudAprobada, "Solicitud de organización #{$solicitud->id} aprobada", $solicitud);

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
            $this->registrar(AccionBitacora::SolicitudRechazada, "Solicitud de organización #{$solicitud->id} rechazada", $solicitud);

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

        DB::transaction(function () use ($solicitud, $administrador, $contrasena) {
            $administrador->password = Hash::make($contrasena);
            $administrador->debe_cambiar_password = true;
            $administrador->save();

            // La organización ya existe: el evento queda en su bitácora.
            $this->registrar(
                AccionBitacora::CredencialesReenviadas,
                "Credenciales del administrador de la solicitud #{$solicitud->id} reenviadas",
                $solicitud, $solicitud->organizacion_creada_id,
            );
        });

        return $this->enviar($administrador->email, new CredencialesOrganizacionMail(
            $solicitud->organizacionCreada->nombre, $administrador->email, $contrasena,
        ));
    }

    // En datos solo el id de la solicitud: nunca el nombre ni el correo del solicitante.
    private function registrar(AccionBitacora $accion, string $descripcion, SolicitudOrganizacion $solicitud, ?int $organizacionId = null): void
    {
        $this->bitacora->registrar($accion, $descripcion, $solicitud, $organizacionId, datos: ['solicitud_id' => $solicitud->id]);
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
}
