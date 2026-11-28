<?php

namespace App\Services;

use App\Enums\EstadoUnidad;
use App\Exceptions\AdhesionNoFinalizadaException;
use App\Exceptions\EstadoUnidadInvalidoException;
use App\Models\Adhesion;
use App\Models\Compra;
use App\Models\Unidad;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

/**
 * Definiciones de conteo en un solo lugar: consulta pública, estado de unidades y reportes.
 * No depende del usuario autenticado: quita el scope de organización y filtra por la
 * adhesión u organización recibida. Se usa withoutGlobalScope('organizacion') y no
 * withoutGlobalScopes() para conservar el filtro de SoftDeletes.
 *
 * Estado efectivo: una reserva vencida cuenta como disponible (RN-11).
 */
class ConsultaAdhesionService
{
    /**
     * @return array{total: int, vendidas: int, disponibles: int, en_proceso: int, extraordinarias: int, monto_recaudado: int, porcentaje: int}
     */
    public function resumen(Adhesion $adhesion): array
    {
        $conteo = $this->conteoPorEstado($adhesion);
        $total = $conteo['total'];
        $vendidas = $conteo[EstadoUnidad::Vendida->value] + $conteo[EstadoUnidad::Retirada->value];

        return [
            'total' => $total,
            'vendidas' => $vendidas,
            'disponibles' => $conteo[EstadoUnidad::Disponible->value],
            'en_proceso' => $conteo[EstadoUnidad::Reservada->value],
            'extraordinarias' => $conteo[EstadoUnidad::Extraordinaria->value],
            'monto_recaudado' => $this->montoRecaudado($adhesion, $conteo),
            'porcentaje' => $total === 0 ? 0 : intdiv($vendidas * 100, $total),
        ];
    }

    /**
     * Cifras del reporte final (RF-12). Con la adhesión finalizada ninguna reserva puede
     * confirmarse, así que toda unidad reservada, vigente o vencida, cuenta como disponible.
     *
     * @return array{disponibles: int, vendidas: int, retiradas: int, extraordinarias: int, monto_recaudado: int}
     *
     * @throws AdhesionNoFinalizadaException
     */
    public function reporteFinal(Adhesion $adhesion): array
    {
        if (! $adhesion->estaFinalizada()) {
            throw new AdhesionNoFinalizadaException($adhesion);
        }

        $conteo = $this->conteoPorEstado($adhesion);

        return [
            'disponibles' => $conteo[EstadoUnidad::Disponible->value] + $conteo[EstadoUnidad::Reservada->value],
            'vendidas' => $conteo[EstadoUnidad::Vendida->value],
            'retiradas' => $conteo[EstadoUnidad::Retirada->value],
            'extraordinarias' => $conteo[EstadoUnidad::Extraordinaria->value],
            'monto_recaudado' => $this->montoRecaudado($adhesion, $conteo),
        ];
    }

    /**
     * Vendidas y retiradas × precio unitario. Las unidades de una compra anulada vuelven a
     * disponible, así que nunca suman; las extraordinarias no suman (RN-07).
     *
     * @param  array<string, int>  $conteo  resultado de conteoPorEstado()
     */
    private function montoRecaudado(Adhesion $adhesion, array $conteo): int
    {
        return ($conteo[EstadoUnidad::Vendida->value] + $conteo[EstadoUnidad::Retirada->value]) * $adhesion->precio_unitario;
    }

    /**
     * Cantidad de unidades por estado efectivo, en una sola consulta, más el total sin extraordinarias.
     *
     * @return array{total: int, disponible: int, reservada: int, vendida: int, retirada: int, extraordinaria: int}
     */
    public function conteoPorEstado(Adhesion $adhesion): array
    {
        $ahora = now();

        $fila = $this->unidades($adhesion)
            ->toBase()
            ->selectRaw('SUM(estado <> ?) AS total', [EstadoUnidad::Extraordinaria->value])
            ->selectRaw('SUM(estado = ? OR (estado = ? AND reservada_hasta <= ?)) AS disponible', [EstadoUnidad::Disponible->value, EstadoUnidad::Reservada->value, $ahora])
            ->selectRaw('SUM(estado = ? AND reservada_hasta > ?) AS reservada', [EstadoUnidad::Reservada->value, $ahora])
            ->selectRaw('SUM(estado = ?) AS vendida', [EstadoUnidad::Vendida->value])
            ->selectRaw('SUM(estado = ?) AS retirada', [EstadoUnidad::Retirada->value])
            ->selectRaw('SUM(estado = ?) AS extraordinaria', [EstadoUnidad::Extraordinaria->value])
            ->first();

        return array_map('intval', (array) $fila);
    }

    /**
     * @return Collection<int, Unidad>
     *
     * @throws EstadoUnidadInvalidoException
     */
    public function unidadesPorEstado(Adhesion $adhesion, ?string $estado = null): Collection
    {
        $consulta = $this->unidades($adhesion)->orderBy('numero');

        if ($estado === null) {
            return $consulta->get();
        }

        $estado = EstadoUnidad::tryFrom($estado) ?? throw new EstadoUnidadInvalidoException;
        $ahora = now();

        match ($estado) {
            EstadoUnidad::Disponible => $consulta->where(fn (Builder $q) => $q
                ->where('estado', EstadoUnidad::Disponible->value)
                ->orWhere(fn (Builder $q) => $q->where('estado', EstadoUnidad::Reservada->value)->where('reservada_hasta', '<=', $ahora))),
            EstadoUnidad::Reservada => $consulta->where('estado', EstadoUnidad::Reservada->value)->where('reservada_hasta', '>', $ahora),
            default => $consulta->where('estado', $estado->value),
        };

        return $consulta->get();
    }

    /**
     * Compras no anuladas agrupadas por comprador normalizado (RF-11). Solo informativo.
     *
     * @return SupportCollection<int, array{nombre: string, telefono: string, correo: string, compras: int, unidades: int, monto: int}>
     */
    public function aportesPorAdherente(int $organizacionId, ?int $adhesionId = null): SupportCollection
    {
        // Nombre y correo: sin espacios sobrantes y en minúsculas; teléfono: solo dígitos.
        $nombre = "LOWER(REGEXP_REPLACE(TRIM(compras.nombre), '[[:space:]]+', ' '))";
        $correo = 'LOWER(TRIM(compras.correo))';
        $telefono = "REGEXP_REPLACE(compras.telefono, '[^0-9]', '')";

        return Compra::withoutGlobalScope('organizacion')
            ->toBase()
            ->join('adhesiones', 'adhesiones.id', '=', 'compras.adhesion_id')
            // Una compra anulada ya no tiene unidades vinculadas; igual se excluye abajo.
            ->leftJoin('unidades', fn ($join) => $join
                ->on('unidades.compra_id', '=', 'compras.id')
                ->whereIn('unidades.estado', [EstadoUnidad::Vendida->value, EstadoUnidad::Retirada->value])
                ->whereNull('unidades.deleted_at'))
            ->where('compras.organizacion_id', $organizacionId)
            ->whereNull('compras.anulada_en')
            ->when($adhesionId !== null, fn ($q) => $q->where('compras.adhesion_id', $adhesionId))
            ->selectRaw("{$nombre} AS nombre, {$telefono} AS telefono, {$correo} AS correo")
            ->selectRaw('COUNT(DISTINCT compras.id) AS compras')
            ->selectRaw('COUNT(unidades.id) AS unidades')
            // Cada fila es una unidad: sumar el precio de su adhesión da unidades × precio por compra.
            ->selectRaw('COALESCE(SUM(CASE WHEN unidades.id IS NOT NULL THEN adhesiones.precio_unitario ELSE 0 END), 0) AS monto')
            ->groupBy(DB::raw($nombre), DB::raw($telefono), DB::raw($correo))
            ->orderByDesc('monto')
            ->orderBy('nombre')
            ->get()
            ->map(fn ($fila) => [
                'nombre' => $fila->nombre,
                'telefono' => $fila->telefono,
                'correo' => $fila->correo,
                'compras' => (int) $fila->compras,
                'unidades' => (int) $fila->unidades,
                'monto' => (int) $fila->monto,
            ]);
    }

    private function unidades(Adhesion $adhesion): Builder
    {
        return Unidad::withoutGlobalScope('organizacion')->where('adhesion_id', $adhesion->id);
    }
}
