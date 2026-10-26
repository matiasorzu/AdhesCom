@extends('layouts.app')

@section('titulo', 'Estado de unidades')

@use('App\Enums\EstadoUnidad')

@php
    $colores = [
        EstadoUnidad::Disponible->value => 'success',
        EstadoUnidad::Reservada->value => 'warning',
        EstadoUnidad::Vendida->value => 'primary',
        EstadoUnidad::Retirada->value => 'secondary',
        EstadoUnidad::Extraordinaria->value => 'info',
    ];
@endphp

@section('contenido')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0">Estado de unidades</h1>
            <p class="text-muted mb-0">{{ $adhesion->motivo }}</p>
        </div>
        <a href="{{ route('adhesiones.show', $adhesion) }}" class="btn btn-outline-secondary">Volver a la adhesión</a>
    </div>

    @if ($aviso)
        <div class="alert alert-warning" role="alert">{{ $aviso }}</div>
    @endif

    {{-- Cada contador filtra la tabla por ese estado. --}}
    <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Filtrar por estado">
        <a href="{{ route('adhesiones.unidades', $adhesion) }}"
            class="btn btn-sm {{ $estado === null ? 'btn-dark' : 'btn-outline-dark' }}" @if ($estado === null) aria-current="true" @endif>
            Todas <span class="badge text-bg-light ms-1">{{ $conteo['total'] + $conteo['extraordinaria'] }}</span>
        </a>
        @foreach (EstadoUnidad::cases() as $caso)
            <a href="{{ route('adhesiones.unidades', [$adhesion, 'estado' => $caso->value]) }}"
                class="btn btn-sm {{ $estado === $caso->value ? 'btn-'.$colores[$caso->value] : 'btn-outline-'.$colores[$caso->value] }}"
                @if ($estado === $caso->value) aria-current="true" @endif>
                {{ $caso->etiqueta() }} <span class="badge text-bg-light ms-1">{{ $conteo[$caso->value] }}</span>
            </a>
        @endforeach
    </nav>

    <p class="small text-muted">Una reserva vencida se muestra como disponible.</p>

    @if ($unidades->isEmpty())
        <p class="text-muted">No hay unidades en este estado.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle bg-white">
                <thead>
                    <tr>
                        <th scope="col">N.º</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Reserva vence</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($unidades as $unidad)
                        @php($efectivo = $unidad->estadoEfectivo())
                        <tr>
                            <td class="fw-semibold">{{ $unidad->numero }}</td>
                            <td><span class="badge text-bg-{{ $colores[$efectivo->value] }}">{{ $efectivo->etiqueta() }}</span></td>
                            <td class="text-nowrap">
                                {{ $efectivo === EstadoUnidad::Reservada ? $unidad->reservada_hasta?->format('d/m/Y H:i') : '' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
