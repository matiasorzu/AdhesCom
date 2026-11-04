<?php

namespace App\Http\Controllers;

use App\Models\Adhesion;
use App\Services\ConsultaAdhesionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Avance de la recaudación (RF-09), sin cuenta. Solo totales: ningún dato de compradores.
 */
class ConsultaPublicaController extends Controller
{
    /**
     * Página principal: adhesiones abiertas (organización aprobada y dentro de sus fechas),
     * con búsqueda por motivo u organización. Las que cierran antes van primero.
     */
    public function inicio(Request $request, ConsultaAdhesionService $consulta): View
    {
        $busqueda = mb_substr(trim((string) $request->query('q')), 0, 100);
        $ahora = now();

        $adhesiones = Adhesion::publicas()
            ->with('organizacion')
            ->where('fecha_inicio', '<=', $ahora)
            ->where('fecha_fin', '>=', $ahora)
            ->when($busqueda !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('motivo', 'like', "%{$busqueda}%")
                ->orWhereHas('organizacion', fn (Builder $q) => $q->where('nombre', 'like', "%{$busqueda}%"))))
            ->orderBy('fecha_fin')
            ->paginate(12)
            ->withQueryString();

        $resumenes = $adhesiones->getCollection()->mapWithKeys(fn (Adhesion $a) => [$a->id => $consulta->resumen($a)]);

        return view('bienvenida', compact('adhesiones', 'resumenes', 'busqueda'));
    }

    public function avance(string $codigo, ConsultaAdhesionService $consulta): View
    {
        // Sin control de fechas: el avance se consulta también después de fecha_fin.
        $adhesion = Adhesion::publicas()->with('organizacion')->where('codigo_publico', $codigo)->firstOrFail();
        $resumen = $consulta->resumen($adhesion);

        return view('publico.avance', compact('adhesion', 'resumen'));
    }
}
