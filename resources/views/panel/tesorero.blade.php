@extends('layouts.app')

@section('titulo', 'Panel')

@section('contenido')
    <x-encabezado titulo="Panel" :subtitulo="'Panel del tesorero. Bienvenido/a, '.auth()->user()->name.'.'" />

    <div class="row row-cols-1 row-cols-md-2 g-3">
        @foreach ([
            ['tesoreria.index', 'tesoreria', 'Tesorería', 'Compras, comprobantes, anulaciones y unidades extraordinarias.'],
            ['adhesiones.index', 'adhesiones', 'Ver adhesiones', 'Listado y detalle de cada adhesión.'],
        ] as [$ruta, $icono, $texto, $detalle])
            <div class="col">
                <a href="{{ route($ruta) }}" class="tarjeta tarjeta--enlace d-flex gap-3 p-3 h-100 text-decoration-none">
                    <span class="icono-cuadro"><x-icono :nombre="$icono" /></span>
                    <span>
                        <span class="d-block fw-semibold text-body">{{ $texto }}</span>
                        <span class="d-block small text-secondary">{{ $detalle }}</span>
                    </span>
                </a>
            </div>
        @endforeach
    </div>
@endsection
