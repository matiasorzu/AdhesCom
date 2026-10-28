<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Enums\EstadoUnidad;
use App\Models\Adhesion;
use App\Models\Unidad;
use Illuminate\Support\Facades\DB;

/**
 * Lo usa un usuario autenticado: mantiene el scope de organización (RN-05).
 */
class UnidadExtraordinariaService
{
    public function __construct(private BitacoraService $bitacora) {}

    /**
     * Registra una unidad extraordinaria, sin QR ni compra, con el número
     * siguiente al mayor de la adhesión (RN-07). No cambia cantidad_unidades.
     */
    public function registrar(Adhesion $adhesion): Unidad
    {
        return DB::transaction(function () use ($adhesion) {
            // Bloquear la adhesión serializa los registros simultáneos sobre ella.
            $adhesion = Adhesion::whereKey($adhesion->getKey())->lockForUpdate()->firstOrFail();

            // withTrashed: el índice único (adhesion_id, numero) incluye las eliminadas.
            $numero = Unidad::withTrashed()->where('adhesion_id', $adhesion->id)->max('numero') + 1;

            // created_by y updated_by los completa RegistraAuditoria.
            $unidad = Unidad::create([
                'organizacion_id' => $adhesion->organizacion_id,
                'adhesion_id' => $adhesion->id,
                'numero' => $numero,
                'estado' => EstadoUnidad::Extraordinaria,
            ]);

            $this->bitacora->registrar(
                AccionBitacora::UnidadExtraordinariaRegistrada,
                "Unidad extraordinaria #{$numero} registrada en la adhesión #{$adhesion->id}",
                $unidad, $adhesion->organizacion_id, $adhesion->id, ['numero' => $numero],
            );

            return $unidad;
        });
    }
}
