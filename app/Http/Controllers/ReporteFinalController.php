<?php

namespace App\Http\Controllers;

use App\Exceptions\AdhesionNoFinalizadaException;
use App\Models\Adhesion;
use App\Services\ConsultaAdhesionService;
use Illuminate\View\View;

/**
 * Reporte final de una adhesión (RF-12). El route model binding con el global scope
 * responde 404 para una adhesión de otra organización (RN-05).
 */
class ReporteFinalController extends Controller
{
    public function show(Adhesion $adhesion, ConsultaAdhesionService $consulta): View
    {
        try {
            $reporte = $consulta->reporteFinal($adhesion);
            $aviso = null;
        } catch (AdhesionNoFinalizadaException $e) {
            $reporte = null;
            $aviso = $e->getMessage();
        }

        return view('reportes.final', compact('adhesion', 'reporte', 'aviso'));
    }
}
