@extends('layouts.app')

@section('titulo', 'Compra anulada')

@section('contenido')
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <h1 class="h3 text-center">{{ $adhesion->motivo }}</h1>

            <div class="alert alert-danger" role="alert">
                <h2 class="h5 alert-heading">Compra anulada</h2>
                <p>Esta compra fue anulada el {{ $compra->anulada_en->format('d/m/Y') }} a las {{ $compra->anulada_en->format('H:i') }}. Su QR ya no sirve para retirar.</p>

                <p class="mb-1 fw-semibold">Motivo:</p>
                <p class="text-break" style="white-space: pre-line">{{ $compra->motivo_anulacion }}</p>

                <p class="mb-0">
                    Unidades que tenía:
                    @foreach ($compra->unidades_anuladas ?? [] as $numero)
                        <span class="badge text-bg-secondary">{{ $numero }}</span>
                    @endforeach
                </p>
            </div>

            <p>Estas unidades volvieron a estar disponibles. Si querés, podés volver a comprar con un nuevo comprobante.</p>

            <a class="btn btn-primary w-100" href="{{ route('publico.adhesion', $adhesion->codigo_publico) }}">Volver a comprar</a>
        </div>
    </div>
@endsection
