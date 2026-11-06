@extends('layouts.app')

@section('titulo', 'Tesorería')

@section('contenido')
    <h1 class="h3 mb-3">Tesorería</h1>

    @if ($adhesiones->isEmpty())
        <p class="text-muted">Todavía no hay adhesiones.</p>
    @else
        <div class="table-responsive tarjeta">
            <table class="table tabla-tarjeta align-middle mb-0">
                <thead>
                    <tr>
                        <th>Motivo</th>
                        <th class="text-end">Vendidas</th>
                        <th class="text-end">Retiradas</th>
                        <th class="text-end">Extraordinarias</th>
                        <th class="text-end">Disponibles</th>
                        <th class="text-end">Compras anuladas</th>
                        <th class="text-end">Total recaudado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($adhesiones as $adhesion)
                        <tr>
                            <td>{{ $adhesion->motivo }}</td>
                            <td class="text-end">{{ $adhesion->vendidas }}</td>
                            <td class="text-end">{{ $adhesion->retiradas }}</td>
                            <td class="text-end">{{ $adhesion->extraordinarias }}</td>
                            <td class="text-end">{{ $adhesion->disponibles }}</td>
                            <td class="text-end">{{ $adhesion->compras_anuladas }}</td>
                            {{-- Las extraordinarias no suman; las unidades de compras anuladas ya volvieron a disponible. --}}
                            <td class="text-end text-nowrap fw-semibold">Gs. {{ number_format(($adhesion->vendidas + $adhesion->retiradas) * $adhesion->precio_unitario, 0, ',', '.') }}</td>
                            <td class="text-end">
                                <a href="{{ route('tesoreria.adhesion', $adhesion) }}" class="btn btn-sm btn-outline-primary">Ver compras</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $adhesiones->links() }}
    @endif
@endsection
