<?php

namespace App\Http\Middleware;

use App\Enums\Rol;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarRol
{
    /**
     * Uso: ->middleware('rol:administrador_organizacion,tesorero')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        if ($usuario === null) {
            return redirect()->guest(route('login'));
        }

        // Rol::from falla si un parámetro no es un rol válido, para detectar errores de tipeo en las rutas.
        $permitidos = array_map(fn (string $rol) => Rol::from($rol), $roles);

        if (! in_array($usuario->rol, $permitidos, true)) {
            abort(403);
        }

        return $next($request);
    }
}
