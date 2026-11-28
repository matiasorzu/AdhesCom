@extends('layouts.app')

@section('titulo', 'Retiro')

@section('contenido')
    <div class="retiro mx-auto">
        <h1 class="visually-hidden">Resultado de la validación</h1>

        <div class="card border-success border-2 shadow-sm">
            <div class="card-header text-bg-success d-flex align-items-center gap-2">
                <x-icono nombre="retiro" />
                <h2 class="h5 mb-0">QR válido</h2>
            </div>
            <div class="card-body">
                <dl class="mb-3">
                    <dt>Adhesión</dt>
                    <dd>{{ $compra->adhesion->motivo }}</dd>

                    <dt>Cantidad de unidades</dt>
                    <dd>{{ $numeros->count() }}</dd>

                    <dt>Números</dt>
                    <dd class="d-flex flex-wrap gap-2 mb-0">
                        @foreach ($numeros as $numero)
                            <span class="badge text-bg-success fs-6">{{ $numero }}</span>
                        @endforeach
                    </dd>
                </dl>

                <form method="POST" action="{{ route('retiro.confirmar') }}">
                    @csrf
                    <input type="hidden" name="codigo" value="{{ $compra->codigo_qr }}">
                    <button type="submit" class="btn btn-success btn-lg w-100 py-3">Confirmar entrega</button>
                </form>
            </div>
        </div>

        <a href="{{ route('retiro.formulario') }}" class="btn btn-outline-light w-100 mt-3">Cancelar</a>
    </div>
@endsection
