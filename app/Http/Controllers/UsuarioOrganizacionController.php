<?php

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Exceptions\CorreoRegistradoException;
use App\Exceptions\RolNoPermitidoException;
use App\Exceptions\UsuarioNoGestionableException;
use App\Http\Requests\CrearUsuarioRequest;
use App\Models\User;
use App\Services\UsuarioOrganizacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Usuarios de la organización gestionados por su administrador.
 * User no usa PerteneceAOrganizacion: toda consulta filtra por la organizacion_id del administrador.
 */
class UsuarioOrganizacionController extends Controller
{
    public function __construct(private UsuarioOrganizacionService $servicio)
    {
    }

    public function index(Request $request): View
    {
        $usuarios = User::where('organizacion_id', $request->user()->organizacion_id)
            ->whereIn('rol', [Rol::Tesorero->value, Rol::EncargadoRetiro->value])
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return view('usuarios.index', compact('usuarios'));
    }

    public function crear(): View
    {
        return view('usuarios.crear');
    }

    public function guardar(CrearUsuarioRequest $request): RedirectResponse
    {
        try {
            $resultado = $this->servicio->crear($request->user(), $request->validated());
        } catch (RolNoPermitidoException $e) {
            return back()->withInput()->withErrors(['rol' => $e->getMessage()]);
        } catch (CorreoRegistradoException $e) {
            return back()->withInput()->withErrors(['email' => $e->getMessage()]);
        }

        $correo = $resultado['usuario']->email;

        return $resultado['correo_enviado']
            ? $this->volver()->with('exito', "Usuario creado. Se enviaron las credenciales a {$correo}.")
            : $this->volver()->with('exito', 'Usuario creado.')->with('correo_fallido',
                "No se pudo enviar el correo con las credenciales a {$correo}. El usuario quedó creado; usá «Reenviar credenciales» para intentarlo de nuevo.");
    }

    public function desactivar(Request $request, string $usuario): RedirectResponse
    {
        return $this->ejecutar($request, $usuario, function (User $usuario) use ($request) {
            $this->servicio->desactivar($request->user(), $usuario);

            return $this->volver()->with('exito', "Se desactivó a {$usuario->name}.");
        });
    }

    public function reactivar(Request $request, string $usuario): RedirectResponse
    {
        return $this->ejecutar($request, $usuario, function (User $usuario) use ($request) {
            $this->servicio->reactivar($request->user(), $usuario);

            return $this->volver()->with('exito', "Se reactivó a {$usuario->name}.");
        });
    }

    public function reenviarCredenciales(Request $request, string $usuario): RedirectResponse
    {
        return $this->ejecutar($request, $usuario, function (User $usuario) use ($request) {
            return $this->servicio->reenviarCredenciales($request->user(), $usuario)
                ? $this->volver()->with('exito', "Se generó una nueva contraseña provisoria y se reenviaron las credenciales a {$usuario->email}.")
                : $this->volver()->with('correo_fallido',
                    "No se pudo enviar el correo con las credenciales a {$usuario->email}. Ya se generó una nueva contraseña provisoria; intentá reenviar de nuevo.");
        });
    }

    /**
     * Resuelve el usuario solo dentro de la organización del administrador: otro responde 404.
     */
    private function ejecutar(Request $request, string $id, \Closure $accion): RedirectResponse
    {
        $usuario = User::where('organizacion_id', $request->user()->organizacion_id)->findOrFail($id);

        try {
            return $accion($usuario);
        } catch (UsuarioNoGestionableException $e) {
            abort_if($e->deOtraOrganizacion, 404);

            return $this->volver()->with('aviso', $e->getMessage());
        }
    }

    private function volver(): RedirectResponse
    {
        return redirect()->route('usuarios.index');
    }
}
