<?php

namespace App\Http\Controllers;

use App\Models\Adhesion;
use App\Services\ConsultaAdhesionService;
use Illuminate\View\View;

/**
 * Avance de la recaudación (RF-09), sin cuenta. Solo totales: ningún dato de compradores.
 */
class ConsultaPublicaController extends Controller
{
    public function avance(string $codigo, ConsultaAdhesionService $consulta): View
    {
        // Sin control de fechas: el avance se consulta también después de fecha_fin.
        $adhesion = Adhesion::publicas()->with('organizacion')->where('codigo_publico', $codigo)->firstOrFail();
        $resumen = $consulta->resumen($adhesion);

        return view('publico.avance', compact('adhesion', 'resumen'));
    }
}
