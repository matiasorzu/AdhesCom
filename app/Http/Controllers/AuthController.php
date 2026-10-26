<?php

namespace App\Http\Controllers;

use App\Http\Middleware\DesactivarUsuarioInactivo;
use App\Http\Requests\CambiarPasswordRequest;
use App\Http\Requests\IniciarSesionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAXIMO_INTENTOS = 5;

    public function mostrarLogin(): View
    {
        return view('auth.login');
    }

    public function iniciarSesion(IniciarSesionRequest $request): RedirectResponse
    {
        $clave = Str::lower($request->input('email')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($clave, self::MAXIMO_INTENTOS)) {
            $segundos = RateLimiter::availableIn($clave);

            throw ValidationException::withMessages([
                'email' => "Demasiados intentos. Probá de nuevo en {$segundos} segundos.",
            ]);
        }

        if (! Auth::attempt($request->only('email', 'password'))) {
            RateLimiter::hit($clave, 60);

            throw ValidationException::withMessages([
                'email' => 'El correo o la contraseña no son correctos.',
            ]);
        }

        $usuario = Auth::user();

        if (! $usuario->activo) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => DesactivarUsuarioInactivo::MENSAJE,
            ]);
        }

        // RN-01: ninguna organización opera sin aprobación del Administrador de Plataforma.
        if ($usuario->organizacion_id !== null && $usuario->organizacion?->estado !== 'aprobada') {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Tu organización no está aprobada para operar. Comunicate con el administrador de la plataforma.',
            ]);
        }

        RateLimiter::clear($clave);
        $request->session()->regenerate();

        return redirect()->intended(route('panel'));
    }

    public function mostrarCambioPassword(): View
    {
        return view('auth.cambiar-password');
    }

    public function cambiarPassword(CambiarPasswordRequest $request): RedirectResponse
    {
        $usuario = $request->user();
        $usuario->password = Hash::make($request->validated('password'));
        $usuario->debe_cambiar_password = false;
        $usuario->save();

        return redirect()->route('panel')->with('exito', 'Contraseña cambiada.');
    }

    public function cerrarSesion(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
