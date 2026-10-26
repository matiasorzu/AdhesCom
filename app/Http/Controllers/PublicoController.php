<?php

namespace App\Http\Controllers;

use App\Enums\EstadoUnidad;
use App\Exceptions\AdhesionFueraDePeriodoException;
use App\Exceptions\CantidadUnidadesInvalidaException;
use App\Exceptions\ReservaVencidaException;
use App\Exceptions\UnidadNoDisponibleException;
use App\Http\Requests\ConfirmarCompraRequest;
use App\Http\Requests\ReservarUnidadesRequest;
use App\Models\Adhesion;
use App\Models\Compra;
use App\Models\Unidad;
use App\Services\CompraService;
use App\Services\QrService;
use App\Services\ReservaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Rutas públicas del adherente, sin cuenta. No dependen del usuario con sesión
 * iniciada: se quita solo el scope de organización (el de SoftDeletes se mantiene)
 * y se filtra siempre por la adhesión o la compra indicada.
 */
class PublicoController extends Controller
{
    public function adhesion(string $codigo): View
    {
        $adhesion = $this->buscarAdhesion($codigo);
        $unidades = $this->unidades($adhesion)->orderBy('numero')->get(['numero', 'estado', 'reservada_hasta']);

        return view('publico.adhesion', compact('adhesion', 'unidades'));
    }

    public function reservar(ReservarUnidadesRequest $request, string $codigo, ReservaService $servicio): RedirectResponse
    {
        $adhesion = $this->buscarAdhesion($codigo);

        try {
            $token = $servicio->reservar($adhesion, $request->validated('numeros'));
        } catch (AdhesionFueraDePeriodoException|CantidadUnidadesInvalidaException|UnidadNoDisponibleException $e) {
            return $this->volverASeleccion($adhesion, $e);
        }

        session()->put($this->claveReserva($adhesion), $token);

        return redirect()->route('publico.comprar', $codigo);
    }

    public function comprar(string $codigo): View|RedirectResponse
    {
        $adhesion = $this->buscarAdhesion($codigo);
        $reservadas = $this->unidadesReservadas($adhesion);

        if ($reservadas->isEmpty()) {
            return $this->volverASeleccion($adhesion, new ReservaVencidaException);
        }

        // Segundos desde el servidor: la cuenta regresiva no depende del reloj del celular.
        $segundosRestantes = max(0, (int) now()->diffInSeconds($reservadas->min('reservada_hasta')));

        return view('publico.comprar', compact('adhesion', 'reservadas', 'segundosRestantes'));
    }

    public function confirmar(ConfirmarCompraRequest $request, string $codigo, CompraService $servicio): RedirectResponse
    {
        $adhesion = $this->buscarAdhesion($codigo);
        $token = session($this->claveReserva($adhesion));

        try {
            if (! $token) {
                throw new ReservaVencidaException;
            }

            $compra = $servicio->confirmar($adhesion, $token, $request->validated(), $request->file('comprobante'));
        } catch (AdhesionFueraDePeriodoException|ReservaVencidaException $e) {
            session()->forget($this->claveReserva($adhesion));

            return $this->volverASeleccion($adhesion, $e);
        }

        session()->forget($this->claveReserva($adhesion));

        return redirect()->route('publico.compra', $compra->codigo_qr)
            ->with('exito', 'Compra confirmada. Guardá este QR: lo vas a necesitar para retirar.');
    }

    public function compra(string $codigoQr, QrService $qr): View
    {
        $compra = Compra::withoutGlobalScope('organizacion')->where('codigo_qr', $codigoQr)->firstOrFail();
        $adhesion = $this->adhesionesPublicas()->findOrFail($compra->adhesion_id);

        // Sin QR ni descarga: las unidades ya no están vinculadas, se muestran las guardadas al anular.
        if ($compra->estaAnulada()) {
            return view('publico.compra-anulada', compact('compra', 'adhesion'));
        }

        $numeros = Unidad::withoutGlobalScope('organizacion')
            ->where('compra_id', $compra->id)
            ->orderBy('numero')
            ->pluck('numero');
        $svg = $qr->svg($compra->codigo_qr);

        return view('publico.compra', compact('compra', 'adhesion', 'numeros', 'svg'));
    }

    private function buscarAdhesion(string $codigo): Adhesion
    {
        return $this->adhesionesPublicas()->where('codigo_publico', $codigo)->firstOrFail();
    }

    /**
     * RN-01: si la organización no está aprobada (pendiente, rechazada o suspendida), 404.
     */
    private function adhesionesPublicas(): Builder
    {
        return Adhesion::withoutGlobalScope('organizacion')
            ->whereHas('organizacion', fn (Builder $consulta) => $consulta->where('estado', 'aprobada'));
    }

    private function unidades(Adhesion $adhesion)
    {
        return Unidad::withoutGlobalScope('organizacion')->where('adhesion_id', $adhesion->id);
    }

    /**
     * Unidades de la reserva guardada en la sesión, si sigue vigente.
     *
     * @return Collection<int, Unidad>
     */
    private function unidadesReservadas(Adhesion $adhesion): Collection
    {
        $token = session($this->claveReserva($adhesion));

        if (! $token) {
            return collect();
        }

        return $this->unidades($adhesion)
            ->where('reserva_token', $token)
            ->where('estado', EstadoUnidad::Reservada->value)
            ->where('reservada_hasta', '>', now())
            ->orderBy('numero')
            ->get();
    }

    // Una clave por adhesión: la misma persona puede tener reservas en adhesiones distintas.
    private function claveReserva(Adhesion $adhesion): string
    {
        return "reservas.{$adhesion->id}";
    }

    private function volverASeleccion(Adhesion $adhesion, \DomainException $e): RedirectResponse
    {
        return redirect()->route('publico.adhesion', $adhesion->codigo_publico)
            ->withErrors(['unidades' => $e->getMessage()]);
    }
}
