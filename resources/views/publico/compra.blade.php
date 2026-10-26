@extends('layouts.app')

@section('titulo', 'Tu compra')

@section('contenido')
    <div class="text-center">
        <h1 class="h3">{{ $adhesion->motivo }}</h1>
        <p class="text-muted">Mostrá este QR al retirar. Sirve una sola vez y para todas las unidades de esta compra.</p>

        <div class="d-inline-block bg-white p-2 border rounded mb-3 qr">
            {!! $svg !!}
        </div>

        <p class="mb-1">
            Unidades:
            @foreach ($numeros as $numero)
                <span class="badge text-bg-primary">{{ $numero }}</span>
            @endforeach
        </p>
        <p class="text-muted small">Confirmada el {{ $compra->confirmada_en->format('d/m/Y H:i') }}</p>

        <a class="btn btn-primary" download="qr-compra-{{ $adhesion->codigo_publico }}.svg"
            href="data:image/svg+xml;base64,{{ base64_encode($svg) }}">Descargar QR</a>
    </div>

    <style>
        /* El SVG trae 300 px fijos; en pantallas angostas se achica sin deformarse. */
        .qr svg { display: block; max-width: 100%; height: auto; }
    </style>
@endsection
