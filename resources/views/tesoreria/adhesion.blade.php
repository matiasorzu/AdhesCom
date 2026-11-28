@extends('layouts.app')

@section('titulo', 'Compras de la adhesión')

@section('contenido')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">{{ $adhesion->motivo }}</h1>
        <div class="d-flex flex-wrap gap-2">
            @if ($adhesion->estaFinalizada())
                <a href="{{ route('adhesiones.reporte-final', $adhesion) }}" class="btn btn-primary">Reporte final</a>
            @endif
            <a href="{{ route('tesoreria.index') }}" class="btn btn-outline-secondary">Volver a tesorería</a>
        </div>
    </div>

    <h2 class="h5">Compras</h2>

    @if ($compras->isEmpty())
        <p class="text-muted">Todavía no hay compras.</p>
    @else
        <div class="table-responsive tarjeta mb-4">
            <table class="table tabla-tarjeta align-middle mb-0">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Adherente</th>
                        <th>Unidades</th>
                        <th class="text-end">Monto</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($compras as $compra)
                        @php
                            // Una compra anulada ya no tiene unidades vinculadas: se usan las guardadas al anular.
                            $numeros = $compra->estaAnulada()
                                ? collect($compra->unidades_anuladas ?? [])
                                : $compra->unidades->sortBy('numero')->pluck('numero');
                            [$estado, $color] = match (true) {
                                $compra->estaAnulada() => ['Anulada', 'danger'],
                                $compra->estaRetirada() => ['Retirada', 'secondary'],
                                default => ['Vigente', 'success'],
                            };
                        @endphp
                        <tr>
                            <td class="text-nowrap">{{ $compra->confirmada_en->format('d/m/Y H:i') }}</td>
                            <td>
                                <div>{{ $compra->nombre }}</div>
                                <div class="small text-muted">{{ $compra->telefono }}</div>
                                <div class="small text-muted text-break">{{ $compra->correo }}</div>
                            </td>
                            <td>
                                @foreach ($numeros as $numero)
                                    <span class="badge text-bg-light border">{{ $numero }}</span>
                                @endforeach
                            </td>
                            <td class="text-end text-nowrap">Gs. {{ number_format($numeros->count() * $adhesion->precio_unitario, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge text-bg-{{ $color }}">{{ $estado }}</span>
                                @if ($compra->estaAnulada())
                                    <div class="small text-muted">{{ $compra->anulada_en->format('d/m/Y H:i') }}</div>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('tesoreria.comprobante', $compra) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">Comprobante</a>
                                @unless ($compra->estaAnulada() || $compra->estaRetirada())
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#anular-{{ $compra->id }}">Anular</button>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Fuera de la tabla: un modal dentro de <tr> no es HTML válido. --}}
        @foreach ($compras as $compra)
            @unless ($compra->estaAnulada() || $compra->estaRetirada())
                <div class="modal fade" id="anular-{{ $compra->id }}" tabindex="-1" aria-labelledby="titulo-anular-{{ $compra->id }}" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <form method="POST" action="{{ route('tesoreria.anular', $compra) }}" class="modal-content"
                            onsubmit="return confirm('¿Seguro que querés anular esta compra? Las unidades volverán a estar disponibles.')">
                            @csrf
                            <div class="modal-header">
                                <h2 class="modal-title h5" id="titulo-anular-{{ $compra->id }}">Anular la compra de {{ $compra->nombre }}</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                            </div>
                            <div class="modal-body">
                                <label for="motivo-{{ $compra->id }}" class="form-label">Motivo de la anulación</label>
                                <textarea name="motivo" id="motivo-{{ $compra->id }}" class="form-control" rows="4" required
                                    maxlength="{{ \App\Services\CompraService::MAXIMO_MOTIVO_ANULACION }}"></textarea>
                                <div class="form-text">El comprador va a ver este motivo en la página de su compra.</div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-danger">Anular compra</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endunless
        @endforeach
    @endif

    <section class="card shadow-sm">
        <div class="card-header unidad--extraordinaria">
            <h2 class="h5 mb-0">Unidades extraordinarias</h2>
        </div>
        <div class="card-body">
            <p class="text-muted small">Registradas por el tesorero fuera del circuito de compra: no tienen QR y no suman al total recaudado.</p>

            @if ($extraordinarias->isEmpty())
                <p class="text-muted">No hay unidades extraordinarias.</p>
            @else
                <ul class="list-group mb-3">
                    @foreach ($extraordinarias as $unidad)
                        <li class="list-group-item d-flex justify-content-between">
                            <span>N.º {{ $unidad->numero }}</span>
                            <span class="text-muted">Registrada el {{ $unidad->created_at->format('d/m/Y H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('tesoreria.extraordinaria', $adhesion) }}"
                onsubmit="return confirm('¿Registrar una unidad extraordinaria en esta adhesión? Se le asignará el número siguiente y no se podrá editar ni eliminar la adhesión.')">
                @csrf
                <button type="submit" class="btn btn-primary">Registrar unidad extraordinaria</button>
            </form>
        </div>
    </section>
@endsection
