@extends('layouts.app')

@section('titulo', 'Avance: '.$adhesion->motivo)

@php($guaranies = fn (int $monto) => 'Gs. '.number_format($monto, 0, ',', '.'))

@section('contenido')
    <div class="compra-publica mx-auto">
        <header class="encabezado-publico mb-3">
            <p class="small mb-1 opacity-75">{{ $adhesion->organizacion->nombre }}</p>
            <h1 class="h4 mb-2">{{ $adhesion->motivo }}</h1>
            <p class="small mb-0">
                Del {{ $adhesion->fecha_inicio->format('d/m/Y H:i') }} al {{ $adhesion->fecha_fin->format('d/m/Y H:i') }}
                · {{ $guaranies($adhesion->precio_unitario) }} por unidad
            </p>
        </header>

        <section class="tarjeta p-3 p-lg-4 mb-3">
            <h2 class="dato-titulo fw-normal mb-1">Monto recaudado</h2>
            <p class="display-6 fw-bold mb-3">{{ $guaranies($resumen['monto_recaudado']) }}</p>

            @include('publico._progreso')
        </section>

        <div class="row row-cols-3 g-2 text-center mb-3">
            @foreach ([[$resumen['vendidas'], 'Vendidas'], [$resumen['disponibles'], 'Disponibles'], [$resumen['en_proceso'], 'En proceso de compra']] as [$valor, $etiqueta])
                <div class="col">
                    <div class="tarjeta p-2 h-100">
                        <div class="dato-valor">{{ $valor }}</div>
                        <div class="small text-secondary">{{ $etiqueta }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <a href="{{ route('publico.adhesion', $adhesion->codigo_publico) }}" class="btn btn-primary btn-lg w-100">Adherirme</a>
    </div>
@endsection
