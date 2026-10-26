<?php

namespace App\Http\Controllers;

use App\Enums\EstadoUnidad;
use App\Exceptions\CompraRetiradaException;
use App\Exceptions\CompraYaAnuladaException;
use App\Exceptions\MotivoAnulacionInvalidoException;
use App\Http\Requests\AnularCompraRequest;
use App\Models\Adhesion;
use App\Models\Compra;
use App\Services\CompraService;
use App\Services\UnidadExtraordinariaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Control del tesorero. El global scope y el route model binding limitan todo a su
 * organización: una adhesión o compra de otra organización responde 404 (RN-05).
 */
class TesoreriaController extends Controller
{
    public function index(): View
    {
        $adhesiones = Adhesion::withCount([
            'unidades as vendidas' => fn (Builder $q) => $q->where('estado', EstadoUnidad::Vendida->value),
            'unidades as retiradas' => fn (Builder $q) => $q->where('estado', EstadoUnidad::Retirada->value),
            'unidades as extraordinarias' => fn (Builder $q) => $q->where('estado', EstadoUnidad::Extraordinaria->value),
            // Una reserva vencida vuelve a estar libre (RN-11): se cuenta como disponible.
            'unidades as disponibles' => fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('estado', EstadoUnidad::Disponible->value)
                ->orWhere(fn (Builder $q) => $q->where('estado', EstadoUnidad::Reservada->value)->where('reservada_hasta', '<=', now()))),
            'compras as compras_anuladas' => fn (Builder $q) => $q->whereNotNull('anulada_en'),
        ])->latest()->paginate(10);

        return view('tesoreria.index', compact('adhesiones'));
    }

    public function adhesion(Adhesion $adhesion): View
    {
        $compras = $adhesion->compras()->with('unidades')->latest('confirmada_en')->get();
        $extraordinarias = $adhesion->unidades()
            ->where('estado', EstadoUnidad::Extraordinaria->value)
            ->orderBy('numero')
            ->get();

        return view('tesoreria.adhesion', compact('adhesion', 'compras', 'extraordinarias'));
    }

    public function comprobante(Compra $compra): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($compra->comprobante), 404);

        return Storage::disk('local')->response($compra->comprobante);
    }

    public function anular(AnularCompraRequest $request, Compra $compra, CompraService $servicio): RedirectResponse
    {
        $volver = redirect()->route('tesoreria.adhesion', $compra->adhesion_id);

        try {
            $servicio->anular($compra, $request->validated('motivo'));
        } catch (CompraYaAnuladaException|CompraRetiradaException|MotivoAnulacionInvalidoException $e) {
            return $volver->withErrors(['compra' => $e->getMessage()]);
        }

        return $volver->with('exito', 'Compra anulada. Sus unidades volvieron a estar disponibles.');
    }

    public function registrarExtraordinaria(Adhesion $adhesion, UnidadExtraordinariaService $servicio): RedirectResponse
    {
        $unidad = $servicio->registrar($adhesion);

        return redirect()->route('tesoreria.adhesion', $adhesion)
            ->with('exito', "Unidad extraordinaria N.º {$unidad->numero} registrada.");
    }
}
