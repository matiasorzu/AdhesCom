<?php

namespace App\Http\Controllers;

use App\Exceptions\AdhesionBloqueadaException;
use App\Http\Requests\ActualizarAdhesionRequest;
use App\Http\Requests\CrearAdhesionRequest;
use App\Models\Adhesion;
use App\Services\AdhesionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdhesionController extends Controller
{
    public function __construct(private AdhesionService $servicio)
    {
    }

    public function index(): View
    {
        // El global scope limita el listado a la organización del usuario.
        return view('adhesiones.index', ['adhesiones' => Adhesion::latest()->paginate(10)]);
    }

    public function create(): View
    {
        return view('adhesiones.formulario', ['adhesion' => new Adhesion]);
    }

    public function store(CrearAdhesionRequest $request): RedirectResponse
    {
        $adhesion = $this->servicio->crear($request->validated());

        return redirect()->route('adhesiones.show', $adhesion)->with('exito', 'Adhesión creada con sus unidades.');
    }

    public function show(Adhesion $adhesion): View
    {
        $totalesPorEstado = $adhesion->unidades()
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        return view('adhesiones.show', compact('adhesion', 'totalesPorEstado'));
    }

    public function edit(Adhesion $adhesion): View|RedirectResponse
    {
        if (! $adhesion->puedeModificarse()) {
            return $this->bloqueada($adhesion, new AdhesionBloqueadaException);
        }

        return view('adhesiones.formulario', compact('adhesion'));
    }

    public function update(ActualizarAdhesionRequest $request, Adhesion $adhesion): RedirectResponse
    {
        try {
            $this->servicio->actualizar($adhesion, $request->validated());
        } catch (AdhesionBloqueadaException $e) {
            return $this->bloqueada($adhesion, $e);
        }

        return redirect()->route('adhesiones.show', $adhesion)->with('exito', 'Adhesión actualizada.');
    }

    public function destroy(Adhesion $adhesion): RedirectResponse
    {
        try {
            $this->servicio->eliminar($adhesion);
        } catch (AdhesionBloqueadaException $e) {
            return $this->bloqueada($adhesion, $e);
        }

        return redirect()->route('adhesiones.index')->with('exito', 'Adhesión eliminada.');
    }

    private function bloqueada(Adhesion $adhesion, AdhesionBloqueadaException $e): RedirectResponse
    {
        return redirect()->route('adhesiones.show', $adhesion)->withErrors(['adhesion' => $e->getMessage()]);
    }
}
