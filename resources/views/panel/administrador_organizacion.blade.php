@extends('layouts.app')

@section('titulo', 'Panel')

@section('contenido')
    <x-encabezado titulo="Panel" :subtitulo="'Panel del administrador de organización. Bienvenido/a, '.auth()->user()->name.'.'">
        <a href="{{ route('adhesiones.create') }}" class="btn btn-primary">Nueva adhesión</a>
    </x-encabezado>

    {{-- Accesos a las secciones. El panel todavía no recibe totales: las tarjetas de resumen quedan para cuando el controlador los calcule. --}}
    <div class="row row-cols-1 row-cols-md-3 g-3">
        @foreach ([
            ['adhesiones.index', 'adhesiones', 'Ver adhesiones', 'Listado y detalle de cada adhesión.'],
            ['usuarios.index', 'usuarios', 'Usuarios', 'Tesoreros y encargados de retiro de tu organización.'],
            ['reportes.adherentes', 'reportes', 'Reporte por adherente', 'Compras agrupadas por comprador.'],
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
