<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un usuario desactivado pierde el acceso aunque ya tuviera la sesión abierta.
 */
class DesactivarUsuarioInactivo
{
    public const MENSAJE = 'Tu usuario está desactivado. Comunicate con el administrador de tu organización.';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->activo) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => self::MENSAJE]);
        }

        return $next($request);
    }
}
