<?php

namespace App\Models\Concerns;

use App\Enums\Rol;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Aísla los registros por organización según el usuario autenticado.
 *
 * ATENCIÓN: las rutas públicas (adherentes sin cuenta) no tienen usuario
 * autenticado, por lo que este scope NO filtra nada en ellas. Esas consultas
 * deben filtrar manualmente (por ejemplo, por adhesión).
 *
 * No aplicar al modelo User: el scope consulta al usuario autenticado y
 * provocaría recursión al autenticar.
 */
trait PerteneceAOrganizacion
{
    public static function bootPerteneceAOrganizacion(): void
    {
        static::addGlobalScope('organizacion', function (Builder $query) {
            $usuario = Auth::user();

            if (! $usuario || $usuario->rol === Rol::AdministradorPlataforma) {
                return;
            }

            if (! $usuario->organizacion_id) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->where($query->getModel()->getTable().'.organizacion_id', $usuario->organizacion_id);
        });

        static::creating(function (Model $modelo) {
            if (! $modelo->organizacion_id) {
                $modelo->organizacion_id = Auth::user()?->organizacion_id;
            }
        });
    }
}
