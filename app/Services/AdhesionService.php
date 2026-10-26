<?php

namespace App\Services;

use App\Enums\EstadoUnidad;
use App\Models\Adhesion;
use App\Models\Unidad;
use Illuminate\Support\Facades\DB;

class AdhesionService
{
    /**
     * Crea la adhesión y genera sus unidades numeradas desde 1 (RN-02).
     *
     * Todo va en una transacción (RF-04): si falla la inserción de las unidades,
     * se revierte también la adhesión, para que nunca quede una adhesión sin
     * sus unidades.
     */
    public function crear(array $datos): Adhesion
    {
        return DB::transaction(function () use ($datos) {
            $adhesion = Adhesion::create($datos);

            // insert() no dispara los eventos del modelo: los traits de organización
            // y auditoría no actúan, así que esos campos y los timestamps van a mano.
            $ahora = now();
            $filas = array_map(fn (int $numero) => [
                'organizacion_id' => $adhesion->organizacion_id,
                'adhesion_id' => $adhesion->id,
                'numero' => $numero,
                'estado' => EstadoUnidad::Disponible->value,
                'created_by' => $adhesion->created_by,
                'updated_by' => $adhesion->updated_by,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ], range(1, $adhesion->cantidad_unidades));

            // Una sola operación: como máximo son 300 filas.
            Unidad::insert($filas);

            return $adhesion;
        });
    }
}
