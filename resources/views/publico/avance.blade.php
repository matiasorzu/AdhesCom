@extends('layouts.app')

@section('titulo', 'Avance: '.$adhesion->motivo)

@php($guaranies = fn (int $monto) => 'Gs. '.number_format($monto, 0, ',', '.'))

@section('contenido')
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <p class="text-muted mb-1">{{ $adhesion->organizacion->nombre }}</p>
            <h1 class="h3">{{ $adhesion->motivo }}</h1>

            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <h2 class="h6 text-muted mb-1">Monto recaudado</h2>
                    <p class="display-6 fw-semibold mb-3">{{ $guaranies($resumen['monto_recaudado']) }}</p>

                    @include('publico._progreso')
                </div>
            </div>

            <div class="row row-cols-3 g-2 text-center mb-3">
                <div class="col">
                    <div class="border rounded bg-white p-2 h-100">
                        <div class="fs-4 fw-semibold">{{ $resumen['vendidas'] }}</div>
                        <div class="small text-muted">Vendidas</div>
                    </div>
                </div>
                <div class="col">
                    <div class="border rounded bg-white p-2 h-100">
                        <div class="fs-4 fw-semibold">{{ $resumen['disponibles'] }}</div>
                        <div class="small text-muted">Disponibles</div>
                    </div>
                </div>
                <div class="col">
                    <div class="border rounded bg-white p-2 h-100">
                        <div class="fs-4 fw-semibold">{{ $resumen['en_proceso'] }}</div>
                        <div class="small text-muted">En proceso de compra</div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5">Desde</dt>
                        <dd class="col-7">{{ $adhesion->fecha_inicio->format('d/m/Y H:i') }}</dd>

                        <dt class="col-5">Hasta</dt>
                        <dd class="col-7">{{ $adhesion->fecha_fin->format('d/m/Y H:i') }}</dd>

                        <dt class="col-5">Precio por unidad</dt>
                        <dd class="col-7 mb-0">{{ $guaranies($adhesion->precio_unitario) }}</dd>
                    </dl>
                </div>
            </div>

            <a href="{{ route('publico.adhesion', $adhesion->codigo_publico) }}" class="btn btn-outline-primary w-100">Ver las unidades</a>
        </div>
    </div>
@endsection
