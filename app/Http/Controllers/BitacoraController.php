<?php

namespace App\Http\Controllers;

use App\Enums\AccionBitacora;
use App\Models\Adhesion;
use App\Models\RegistroOperacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Historial de operaciones, solo de lectura. La organización ve su bitácora;
 * la plataforma, solo los eventos sin organización.
 */
class BitacoraController extends Controller
{
    private const POR_PAGINA = 25;

    public function index(Request $request): View
    {
        $filtros = $this->validarFiltros($request, conAdhesion: true);

        // Filtro explícito además del global scope.
        $registros = $this->filtrar(
            RegistroOperacion::where('organizacion_id', $request->user()->organizacion_id), $filtros,
        );

        // withTrashed: una adhesión eliminada conserva su historial.
        $adhesiones = Adhesion::withTrashed()->orderBy('motivo')->get(['id', 'motivo']);

        return view('bitacora.index', [
            'titulo' => 'Historial de la organización',
            'ruta' => 'bitacora.index',
            'registros' => $registros,
            'adhesiones' => $adhesiones,
            'filtros' => $filtros,
        ]);
    }

    public function plataforma(Request $request): View
    {
        $filtros = $this->validarFiltros($request, conAdhesion: false);

        return view('bitacora.index', [
            'titulo' => 'Historial de la plataforma',
            'ruta' => 'plataforma.bitacora',
            'registros' => $this->filtrar(RegistroOperacion::whereNull('organizacion_id'), $filtros),
            'adhesiones' => null,
            'filtros' => $filtros,
        ]);
    }

    private function validarFiltros(Request $request, bool $conAdhesion): array
    {
        return $request->validate([
            'accion' => ['nullable', Rule::enum(AccionBitacora::class)],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            ...($conAdhesion ? ['adhesion' => ['nullable', 'integer']] : []),
        ], [], ['accion' => 'acción', 'desde' => 'fecha desde', 'hasta' => 'fecha hasta', 'adhesion' => 'adhesión']);
    }

    private function filtrar(Builder $consulta, array $filtros)
    {
        return $consulta
            ->with('user')
            ->when($filtros['accion'] ?? null, fn ($q, $accion) => $q->where('accion', $accion))
            ->when($filtros['desde'] ?? null, fn ($q, $desde) => $q->where('created_at', '>=', $desde.' 00:00:00'))
            ->when($filtros['hasta'] ?? null, fn ($q, $hasta) => $q->where('created_at', '<=', $hasta.' 23:59:59'))
            ->when($filtros['adhesion'] ?? null, fn ($q, $adhesion) => $q->where('adhesion_id', $adhesion))
            // El id desempata los registros del mismo segundo.
            ->latest()
            ->latest('id')
            ->paginate(self::POR_PAGINA)
            ->withQueryString();
    }
}
