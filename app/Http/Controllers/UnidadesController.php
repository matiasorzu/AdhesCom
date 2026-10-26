<?php

namespace App\Http\Controllers;

use App\Exceptions\EstadoUnidadInvalidoException;
use App\Models\Adhesion;
use App\Services\ConsultaAdhesionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Estado de las unidades de una adhesión (RF-10). El route model binding pasa por el
 * scope de organización: una adhesión de otra organización responde 404 (RN-05).
 */
class UnidadesController extends Controller
{
    public function index(Request $request, Adhesion $adhesion, ConsultaAdhesionService $consulta): View
    {
        $estado = $request->query('estado');
        $aviso = null;

        try {
            $unidades = $consulta->unidadesPorEstado($adhesion, is_string($estado) && $estado !== '' ? $estado : null);
        } catch (EstadoUnidadInvalidoException $e) {
            $aviso = $e->getMessage().' Se muestran todas las unidades.';
            $estado = null;
            $unidades = $consulta->unidadesPorEstado($adhesion);
        }

        $conteo = $consulta->conteoPorEstado($adhesion);

        return view('adhesiones.unidades', compact('adhesion', 'unidades', 'conteo', 'estado', 'aviso'));
    }
}
