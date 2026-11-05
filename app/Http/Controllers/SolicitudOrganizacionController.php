<?php

namespace App\Http\Controllers;

use App\Exceptions\SolicitudDuplicadaException;
use App\Http\Requests\SolicitarOrganizacionRequest;
use App\Services\SolicitudOrganizacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Formulario público para solicitar una organización, sin cuenta.
 */
class SolicitudOrganizacionController extends Controller
{
    public function formulario(): View
    {
        return view('solicitudes.formulario');
    }

    public function enviar(SolicitarOrganizacionRequest $request, SolicitudOrganizacionService $servicio): RedirectResponse
    {
        try {
            $servicio->solicitar($request->safe()->except('nota'), $request->file('nota'));
        } catch (SolicitudDuplicadaException $e) {
            return back()->withInput()->withErrors([$e->campo => $e->getMessage()]);
        }

        return redirect()->route('solicitudes.enviada')->with('solicitud_enviada', true);
    }

    public function enviada(): View|RedirectResponse
    {
        // Solo se llega desde un envío correcto.
        if (! session('solicitud_enviada')) {
            return redirect()->route('solicitudes.formulario');
        }

        return view('solicitudes.enviada');
    }
}
