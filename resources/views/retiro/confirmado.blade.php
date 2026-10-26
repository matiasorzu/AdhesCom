@extends('layouts.app')

@section('titulo', 'Retiro')

@section('contenido')
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="alert alert-success" role="alert">
                <h1 class="h4 alert-heading">Entrega registrada</h1>
                <p class="mb-0">
                    Retirado el {{ $compra->retirada_en->format('d/m/Y') }}
                    a las {{ $compra->retirada_en->format('H:i') }}.
                </p>
            </div>

            <a href="{{ route('retiro.formulario') }}" class="btn btn-primary btn-lg w-100">Validar otro código</a>
        </div>
    </div>
@endsection
