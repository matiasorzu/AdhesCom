<?php

namespace App\Services;

use App\Enums\EstadoUnidad;
use App\Exceptions\AdhesionFueraDePeriodoException;
use App\Exceptions\CantidadUnidadesInvalidaException;
use App\Exceptions\UnidadNoDisponibleException;
use App\Models\Adhesion;
use App\Models\Unidad;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Se usa desde rutas públicas: no depende del usuario autenticado y filtra
 * siempre por la adhesión indicada. Se quita solo el scope de organización;
 * el de SoftDeletes se mantiene para no reservar unidades eliminadas.
 */
class ReservaService
{
    /**
     * Bloquea las unidades elegidas por minutos_bloqueo (RN-10, RN-11).
     *
     * @param  array<int>  $numeros
     * @return string reserva_token común a todas las unidades reservadas
     *
     * @throws AdhesionFueraDePeriodoException
     * @throws CantidadUnidadesInvalidaException
     * @throws UnidadNoDisponibleException
     */
    public function reservar(Adhesion $adhesion, array $numeros): string
    {
        if (! $adhesion->estaVigente()) {
            throw new AdhesionFueraDePeriodoException($adhesion);
        }

        $numeros = array_values(array_unique(array_map('intval', $numeros)));
        $maximo = config('adhesiones.max_unidades_por_compra');

        if (count($numeros) < 1 || count($numeros) > $maximo) {
            throw new CantidadUnidadesInvalidaException($maximo);
        }

        return DB::transaction(function () use ($adhesion, $numeros) {
            // lockForUpdate: dos personas no pueden reservar la misma unidad a la vez.
            $unidades = Unidad::withoutGlobalScope('organizacion')
                ->where('adhesion_id', $adhesion->id)
                ->whereIn('numero', $numeros)
                ->lockForUpdate()
                ->get();

            $reservables = $unidades->filter(fn (Unidad $unidad) => $unidad->estaLibre());

            // También cubre números que no existen en la adhesión.
            $noDisponibles = array_values(array_diff($numeros, $reservables->pluck('numero')->all()));
            if ($noDisponibles) {
                sort($noDisponibles);
                throw new UnidadNoDisponibleException($noDisponibles);
            }

            $token = Str::random(40);

            Unidad::withoutGlobalScope('organizacion')
                ->whereKey($reservables->modelKeys())
                ->update([
                    'estado' => EstadoUnidad::Reservada->value,
                    'reservada_hasta' => now()->addMinutes(config('adhesiones.minutos_bloqueo')),
                    'reserva_token' => $token,
                ]);

            return $token;
        });
    }
}
