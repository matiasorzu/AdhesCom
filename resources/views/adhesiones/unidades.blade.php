@extends('layouts.app')

@section('titulo', 'Estado de unidades')

@use('App\Enums\EstadoUnidad')

@section('contenido')
    <nav aria-label="Ruta de navegación">
        <ol class="breadcrumb small mb-3">
            <li class="breadcrumb-item"><a href="{{ route('panel') }}">Panel</a></li>
            <li class="breadcrumb-item"><a href="{{ route('adhesiones.index') }}">Adhesiones</a></li>
            <li class="breadcrumb-item"><a href="{{ route('adhesiones.show', $adhesion) }}">{{ $adhesion->motivo }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">Unidades</li>
        </ol>
    </nav>

    <x-encabezado titulo="Unidades de la adhesión" :subtitulo="$adhesion->motivo" />

    @if ($aviso)
        <div class="alert alert-warning" role="alert">{{ $aviso }}</div>
    @endif

    <section class="tarjeta p-3 p-lg-4">
        {{-- Cada filtro es un enlace con ?estado=: lo resuelve el controlador. --}}
        <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Filtrar por estado">
            <a href="{{ route('adhesiones.unidades', $adhesion) }}"
                @class(['btn btn-sm rounded-pill filtro-pildora', 'filtro-pildora--activa' => $estado === null])
                @if ($estado === null) aria-current="true" @endif>
                Todas <span class="badge rounded-pill text-bg-light ms-1">{{ $conteo['total'] + $conteo['extraordinaria'] }}</span>
            </a>
            @foreach (EstadoUnidad::cases() as $caso)
                <a href="{{ route('adhesiones.unidades', [$adhesion, 'estado' => $caso->value]) }}"
                    @class(['btn btn-sm rounded-pill filtro-pildora', 'filtro-pildora--activa' => $estado === $caso->value])
                    @if ($estado === $caso->value) aria-current="true" @endif>
                    <span class="punto unidad--{{ $caso->value }}" aria-hidden="true"></span>
                    {{ $caso->etiqueta() }} <span class="badge rounded-pill text-bg-light ms-1">{{ $conteo[$caso->value] }}</span>
                </a>
            @endforeach
        </nav>

        <p class="small text-secondary">Una reserva vencida se muestra como disponible.</p>

        @if ($unidades->isEmpty())
            <p class="text-secondary mb-0">No hay unidades en este estado.</p>
        @else
            <ul class="grilla-unidades list-unstyled mb-0">
                @foreach ($unidades as $unidad)
                    @php
                        $efectivo = $unidad->estadoEfectivo();
                        $vence = $efectivo === EstadoUnidad::Reservada ? $unidad->reservada_hasta?->format('d/m/Y H:i') : null;
                    @endphp
                    <li class="unidad unidad--{{ $efectivo->value }}" title="N.º {{ $unidad->numero }}: {{ $efectivo->etiqueta() }}{{ $vence ? ' hasta '.$vence : '' }}">
                        {{ $unidad->numero }}
                        <span class="visually-hidden">{{ $efectivo->etiqueta() }}</span>
                        @if ($vence)
                            <span class="visually-hidden">, reserva vence el {{ $vence }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
