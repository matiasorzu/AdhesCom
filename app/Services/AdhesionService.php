<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Enums\EstadoUnidad;
use App\Exceptions\AdhesionBloqueadaException;
use App\Models\Adhesion;
use App\Models\Unidad;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdhesionService
{
    public function __construct(private BitacoraService $bitacora) {}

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
            $this->generarUnidades($adhesion);

            $this->bitacora->registrar(
                AccionBitacora::AdhesionCreada, "Adhesión #{$adhesion->id} creada con {$adhesion->cantidad_unidades} unidades",
                $adhesion, $adhesion->organizacion_id, $adhesion->id,
            );

            return $adhesion;
        });
    }

    /**
     * Actualiza la adhesión si todas sus unidades están disponibles (RN-09).
     *
     * @throws AdhesionBloqueadaException
     */
    public function actualizar(Adhesion $adhesion, array $datos): Adhesion
    {
        return DB::transaction(function () use ($adhesion, $datos) {
            $this->verificarQuePuedeModificarse($adhesion);

            $adhesion->fill($datos);
            $cambiaCantidad = $adhesion->isDirty('cantidad_unidades');
            $cambios = collect($adhesion->getDirty())
                ->map(fn ($nuevo, $campo) => [$adhesion->getRawOriginal($campo), $nuevo])
                ->all();
            $adhesion->save();

            if ($cambiaCantidad) {
                // Borrado físico: todas están disponibles (nunca se vendieron) y con
                // soft delete el índice único (adhesion_id, numero) impediría regenerarlas.
                $adhesion->unidades()->forceDelete();
                $this->generarUnidades($adhesion);
            }

            $this->bitacora->registrar(
                AccionBitacora::AdhesionActualizada, "Adhesión #{$adhesion->id} actualizada",
                $adhesion, $adhesion->organizacion_id, $adhesion->id, $cambios,
            );

            return $adhesion;
        });
    }

    /**
     * Aplica soft delete a la adhesión y a sus unidades si todas están disponibles (RN-09).
     *
     * @throws AdhesionBloqueadaException
     */
    public function eliminar(Adhesion $adhesion): void
    {
        DB::transaction(function () use ($adhesion) {
            $this->verificarQuePuedeModificarse($adhesion);

            $adhesion->unidades()->delete();
            $adhesion->delete();

            $this->bitacora->registrar(
                AccionBitacora::AdhesionEliminada, "Adhesión #{$adhesion->id} eliminada",
                $adhesion, $adhesion->organizacion_id, $adhesion->id,
            );
        });
    }

    private function verificarQuePuedeModificarse(Adhesion $adhesion): void
    {
        // Bloquea las unidades hasta el fin de la transacción, para que nadie las
        // reserve entre la verificación y el cambio.
        $adhesion->unidades()->lockForUpdate()->get();

        if (! $adhesion->puedeModificarse()) {
            throw new AdhesionBloqueadaException;
        }
    }

    private function generarUnidades(Adhesion $adhesion): void
    {
        // insert() no dispara los eventos del modelo: los traits de organización
        // y auditoría no actúan, así que esos campos y los timestamps van a mano.
        $ahora = now();
        $usuarioId = Auth::id();
        $filas = array_map(fn (int $numero) => [
            'organizacion_id' => $adhesion->organizacion_id,
            'adhesion_id' => $adhesion->id,
            'numero' => $numero,
            'estado' => EstadoUnidad::Disponible->value,
            'created_by' => $usuarioId,
            'updated_by' => $usuarioId,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ], range(1, $adhesion->cantidad_unidades));

        // Una sola operación: como máximo son 300 filas.
        Unidad::insert($filas);
    }
}
