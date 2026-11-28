@extends('layouts.app')

@section('titulo', 'Reporte final')

@php($guaranies = fn (int $monto) => 'Gs. '.number_format($monto, 0, ',', '.'))

@section('contenido')
    <nav aria-label="Ruta de navegación">
        <ol class="breadcrumb small mb-3">
            <li class="breadcrumb-item"><a href="{{ route('panel') }}">Panel</a></li>
            <li class="breadcrumb-item"><a href="{{ route('adhesiones.index') }}">Adhesiones</a></li>
            <li class="breadcrumb-item text-truncate"><a href="{{ route('adhesiones.show', $adhesion) }}">{{ $adhesion->motivo }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">Reporte final</li>
        </ol>
    </nav>

    <section class="tarjeta p-3 p-lg-4 mb-3">
        <h1 class="h3 mb-1">Reporte final: {{ $adhesion->motivo }}</h1>
        <dl class="row small mb-0">
            <dt class="col-sm-4 col-lg-3">Categoría</dt>
            <dd class="col-sm-8 col-lg-9">{{ $adhesion->categoria }}</dd>
            <dt class="col-sm-4 col-lg-3">Fechas</dt>
            <dd class="col-sm-8 col-lg-9">{{ $adhesion->fecha_inicio->format('d/m/Y H:i') }} al {{ $adhesion->fecha_fin->format('d/m/Y H:i') }}</dd>
            <dt class="col-sm-4 col-lg-3">Precio unitario</dt>
            <dd class="col-sm-8 col-lg-9">{{ $guaranies($adhesion->precio_unitario) }}</dd>
            <dt class="col-sm-4 col-lg-3">Cantidad de unidades</dt>
            <dd class="col-sm-8 col-lg-9 mb-0">{{ $adhesion->cantidad_unidades }}</dd>
        </dl>
    </section>

    @if ($aviso)
        <div class="alert alert-info" role="status">{{ $aviso }}</div>
    @else
        <section class="tarjeta p-3 p-lg-4 mb-3">
            <div class="dato-titulo">Total recaudado</div>
            <div class="dato-valor mt-1">{{ $guaranies($reporte['monto_recaudado']) }}</div>
            <p class="small text-secondary mb-0 mt-2">
                Unidades vendidas y retiradas de compras no anuladas × precio unitario.
            </p>
        </section>

        <h2 class="visually-hidden">Unidades</h2>
        <div class="row row-cols-1 row-cols-sm-3 g-3 mb-3">
            @foreach (['Disponibles' => [$reporte['disponibles'], 'disponible'], 'Vendidas' => [$reporte['vendidas'], 'vendida'], 'Retiradas' => [$reporte['retiradas'], 'retirada']] as $etiqueta => [$cantidad, $estado])
                <div class="col">
                    <div class="tarjeta p-3 h-100">
                        <div class="dato-titulo d-flex align-items-center gap-2">
                            <span class="punto unidad--{{ $estado }}" aria-hidden="true"></span>{{ $etiqueta }}
                        </div>
                        <div class="dato-valor mt-1">{{ $cantidad }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <section class="tarjeta p-3 p-lg-4">
            <h2 class="h5 d-flex align-items-center gap-2">
                <span class="punto unidad--extraordinaria" aria-hidden="true"></span>Unidades extraordinarias
            </h2>
            <div class="dato-valor">{{ $reporte['extraordinarias'] }}</div>
            <p class="small text-secondary mb-0 mt-2">
                Registradas aparte por el tesorero. No se suman al total recaudado ni a la cantidad de unidades.
            </p>
        </section>
    @endif
@endsection
