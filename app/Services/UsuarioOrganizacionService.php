<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Enums\Rol;
use App\Exceptions\CorreoRegistradoException;
use App\Exceptions\RolNoPermitidoException;
use App\Exceptions\UsuarioNoGestionableException;
use App\Mail\CredencialesUsuarioMail;
use App\Models\User;
use App\Services\Concerns\EnviaCredenciales;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Usuarios de una organización gestionados por su administrador.
 * User no usa PerteneceAOrganizacion: todo se filtra por la organizacion_id del administrador.
 */
class UsuarioOrganizacionService
{
    use EnviaCredenciales;

    private const ROLES_GESTIONABLES = [Rol::Tesorero, Rol::EncargadoRetiro];

    public function __construct(private BitacoraService $bitacora) {}

    /**
     * @param  array{name: string, email: string, rol: Rol|string}  $datos  organizacion_id se ignora.
     * @return array{usuario: User, correo_enviado: bool}
     *
     * @throws UsuarioNoGestionableException
     * @throws RolNoPermitidoException
     * @throws CorreoRegistradoException
     */
    public function crear(User $admin, array $datos): array
    {
        $this->comprobarAdministrador($admin);

        $rol = $datos['rol'] instanceof Rol ? $datos['rol'] : Rol::tryFrom((string) $datos['rol']);

        if (! in_array($rol, self::ROLES_GESTIONABLES, true)) {
            throw new RolNoPermitidoException;
        }

        $correo = mb_strtolower(trim($datos['email']));
        $contrasena = $this->contrasenaProvisoria();

        $usuario = DB::transaction(function () use ($admin, $datos, $rol, $correo, $contrasena) {
            if (User::whereRaw('LOWER(email) = ?', [$correo])->exists()) {
                throw new CorreoRegistradoException;
            }

            $usuario = new User([
                'name' => trim($datos['name']),
                'email' => $correo,
                'password' => Hash::make($contrasena),
                'organizacion_id' => $admin->organizacion_id,
                'rol' => $rol,
            ]);
            $usuario->debe_cambiar_password = true;
            $usuario->save();

            $this->registrar(AccionBitacora::UsuarioCreado, "Usuario #{$usuario->id} creado con el rol {$rol->etiqueta()}", $usuario);

            return $usuario;
        });

        return [
            'usuario' => $usuario,
            'correo_enviado' => $this->enviarCredenciales($admin, $usuario, $contrasena),
        ];
    }

    /**
     * @throws UsuarioNoGestionableException
     */
    public function desactivar(User $admin, User $usuario): void
    {
        $this->comprobarGestionable($admin, $usuario);

        DB::transaction(function () use ($usuario) {
            $usuario->activo = false;
            $usuario->save();

            $this->registrar(AccionBitacora::UsuarioDesactivado, "Usuario #{$usuario->id} desactivado", $usuario);
        });
    }

    /**
     * @throws UsuarioNoGestionableException
     */
    public function reactivar(User $admin, User $usuario): void
    {
        $this->comprobarGestionable($admin, $usuario);

        DB::transaction(function () use ($usuario) {
            $usuario->activo = true;
            $usuario->save();

            $this->registrar(AccionBitacora::UsuarioReactivado, "Usuario #{$usuario->id} reactivado", $usuario);
        });
    }

    /**
     * Genera una nueva contraseña provisoria y la reenvía. Devuelve si el correo se envió.
     *
     * @throws UsuarioNoGestionableException
     */
    public function reenviarCredenciales(User $admin, User $usuario): bool
    {
        $this->comprobarGestionable($admin, $usuario);

        $contrasena = $this->contrasenaProvisoria();

        DB::transaction(function () use ($usuario, $contrasena) {
            $usuario->password = Hash::make($contrasena);
            $usuario->debe_cambiar_password = true;
            $usuario->save();

            $this->registrar(AccionBitacora::CredencialesReenviadas, "Credenciales del usuario #{$usuario->id} reenviadas", $usuario);
        });

        return $this->enviarCredenciales($admin, $usuario, $contrasena);
    }

    // En datos solo user_id y rol. La organización es la del usuario, ya comprobada igual a la del administrador.
    private function registrar(AccionBitacora $accion, string $descripcion, User $usuario): void
    {
        $this->bitacora->registrar($accion, $descripcion, $usuario, $usuario->organizacion_id, datos: [
            'user_id' => $usuario->id,
            'rol' => $usuario->rol->value,
        ]);
    }

    // Sin esto, un administrador de plataforma (organizacion_id nulo) crearía usuarios sin organización.
    private function comprobarAdministrador(User $admin): void
    {
        if ($admin->rol !== Rol::AdministradorOrganizacion || $admin->organizacion_id === null) {
            throw UsuarioNoGestionableException::sinPermiso();
        }
    }

    private function comprobarGestionable(User $admin, User $usuario): void
    {
        $this->comprobarAdministrador($admin);

        if ($usuario->organizacion_id !== $admin->organizacion_id) {
            throw UsuarioNoGestionableException::deOtraOrganizacion();
        }

        if ($usuario->is($admin)) {
            throw UsuarioNoGestionableException::propioUsuario();
        }

        if (! in_array($usuario->rol, self::ROLES_GESTIONABLES, true)) {
            throw UsuarioNoGestionableException::rolNoGestionable();
        }
    }

    private function enviarCredenciales(User $admin, User $usuario, string $contrasena): bool
    {
        return $this->enviar($usuario->email, new CredencialesUsuarioMail(
            $admin->organizacion->nombre, $usuario->name, $usuario->rol, $usuario->email, $contrasena,
        ));
    }
}
