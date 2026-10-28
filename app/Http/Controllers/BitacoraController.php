<?php

namespace App\Http\Controllers;

use App\Enums\AccionBitacora;
use App\Models\Adhesion;
use App\Models\RegistroOperacion;
use App\Models\User;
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
        $organizacionId = $request->user()->organizacion_id;

        $filtros = $this->validarFiltros($request, [
            // exists no mira deleted_at: una adhesión eliminada conserva su historial.
            'adhesion' => ['nullable', 'integer', Rule::exists('adhesiones', 'id')->where('organizacion_id', $organizacionId)],
            'usuario' => ['nullable', 'integer', Rule::exists('users', 'id')->where('organizacion_id', $organizacionId)],
        ]);

        // Filtro explícito además del global scope.
        $registros = $this->filtrar(RegistroOperacion::where('organizacion_id', $organizacionId), $filtros);

        return view('bitacora.index', [
            'titulo' => 'Historial de la organización',
            'ruta' => 'bitacora.index',
            'registros' => $registros,
            'adhesiones' => Adhesion::withTrashed()->where('organizacion_id', $organizacionId)->orderBy('motivo')->get(['id', 'motivo']),
            'usuarios' => User::where('organizacion_id', $organizacionId)->orderBy('name')->get(['id', 'name']),
            'filtros' => $filtros,
        ]);
    }

    public function plataforma(Request $request): View
    {
        $usuarios = User::whereIn('id', RegistroOperacion::whereNull('organizacion_id')->whereNotNull('user_id')->select('user_id'))
            ->orderBy('name')
            ->get(['id', 'name']);

        $filtros = $this->validarFiltros($request, [
            'usuario' => ['nullable', 'integer', Rule::in($usuarios->modelKeys())],
        ]);

        return view('bitacora.index', [
            'titulo' => 'Historial de la plataforma',
            'ruta' => 'plataforma.bitacora',
            'registros' => $this->filtrar(RegistroOperacion::whereNull('organizacion_id'), $filtros),
            'adhesiones' => null,
            'usuarios' => $usuarios,
            'filtros' => $filtros,
        ]);
    }

    private function validarFiltros(Request $request, array $reglas): array
    {
        return $request->validate([
            'accion' => ['nullable', Rule::enum(AccionBitacora::class)],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            ...$reglas,
        ], [], ['accion' => 'acción', 'desde' => 'fecha desde', 'hasta' => 'fecha hasta', 'adhesion' => 'adhesión']);
    }

    private function filtrar(Builder $consulta, array $filtros)
    {
        return $consulta
            ->with(['user', 'adhesion' => fn ($q) => $q->withTrashed()])
            ->when($filtros['accion'] ?? null, fn ($q, $accion) => $q->where('accion', $accion))
            ->when($filtros['desde'] ?? null, fn ($q, $desde) => $q->where('created_at', '>=', $desde.' 00:00:00'))
            ->when($filtros['hasta'] ?? null, fn ($q, $hasta) => $q->where('created_at', '<=', $hasta.' 23:59:59'))
            ->when($filtros['adhesion'] ?? null, fn ($q, $adhesion) => $q->where('adhesion_id', $adhesion))
            ->when($filtros['usuario'] ?? null, fn ($q, $usuario) => $q->where('user_id', $usuario))
            // El id desempata los registros del mismo segundo.
            ->latest()
            ->latest('id')
            ->paginate(self::POR_PAGINA)
            ->withQueryString();
    }
}
