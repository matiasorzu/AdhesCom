<?php

namespace App\Http\Controllers;

use App\Models\Adhesion;
use App\Services\ConsultaAdhesionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Reporte por adherente (RF-11). Solo informativo: no restringe ninguna compra.
 */
class ReporteAdherentesController extends Controller
{
    public function index(Request $request, ConsultaAdhesionService $consulta): View
    {
        // El global scope limita el selector a las adhesiones de la organización.
        $adhesiones = Adhesion::orderBy('motivo')->get(['id', 'motivo']);
        $adhesionId = filter_var($request->query('adhesion'), FILTER_VALIDATE_INT) ?: null;
        $aviso = null;

        if ($request->filled('adhesion') && ! $adhesiones->contains('id', $adhesionId)) {
            $aviso = 'La adhesión indicada no es válida. Se muestran todas las adhesiones.';
            $adhesionId = null;
        }

        $aportes = $consulta->aportesPorAdherente($request->user()->organizacion_id, $adhesionId);

        return view('reportes.adherentes', compact('adhesiones', 'adhesionId', 'aportes', 'aviso'));
    }
}
