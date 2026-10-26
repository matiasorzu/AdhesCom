<?php

namespace App\Http\Controllers;

use App\Exceptions\CompraNoRetirableException;
use App\Exceptions\QrAnuladoException;
use App\Exceptions\QrInvalidoException;
use App\Exceptions\QrYaUtilizadoException;
use App\Http\Requests\ValidarCodigoQrRequest;
use App\Services\RetiroService;
use Illuminate\View\View;

/**
 * Retiro con validación del QR. Solo traduce las excepciones de RetiroService a pantallas;
 * no se muestran los datos personales ni el comprobante del adherente.
 */
class RetiroController extends Controller
{
    public function formulario(): View
    {
        return view('retiro.formulario');
    }

    public function consultar(ValidarCodigoQrRequest $request, RetiroService $servicio): View
    {
        try {
            $compra = $servicio->consultar($request->validated('codigo'));
        } catch (QrInvalidoException|QrAnuladoException|QrYaUtilizadoException $e) {
            return $this->rechazo($e);
        }

        return view('retiro.consulta', [
            'compra' => $compra,
            'numeros' => $compra->unidades->sortBy('numero')->pluck('numero'),
        ]);
    }

    public function confirmar(ValidarCodigoQrRequest $request, RetiroService $servicio): View
    {
        try {
            $compra = $servicio->confirmar($request->validated('codigo'));
        } catch (QrInvalidoException|QrAnuladoException|QrYaUtilizadoException|CompraNoRetirableException $e) {
            return $this->rechazo($e);
        }

        return view('retiro.confirmado', compact('compra'));
    }

    // Ya utilizado se muestra en amarillo (warning); el resto, en rojo (danger).
    private function rechazo(\DomainException $e): View
    {
        return view('retiro.formulario', [
            'rechazo' => $e->getMessage(),
            'color' => $e instanceof QrYaUtilizadoException ? 'warning' : 'danger',
            'titulo' => match (true) {
                $e instanceof QrYaUtilizadoException => 'Ya retirado',
                $e instanceof QrAnuladoException => 'Compra anulada',
                default => 'QR no válido',
            },
        ]);
    }
}
