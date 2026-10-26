@extends('layouts.app')

@section('titulo', 'Retiro')

@section('contenido')
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <h1 class="h3 mb-3">Validar QR de retiro</h1>

            @isset($rechazo)
                <div class="alert alert-{{ $color }}" role="alert">
                    <h2 class="h5 alert-heading">{{ $titulo }}</h2>
                    <p class="mb-0">{{ $rechazo }}</p>
                </div>
            @endisset

            <form method="POST" action="{{ route('retiro.consultar') }}">
                @csrf

                <label for="codigo" class="form-label">Código del QR</label>
                {{-- Sin autocapitalizar ni autocorregir: el código distingue mayúsculas y minúsculas. --}}
                <input type="text" name="codigo" id="codigo" class="form-control form-control-lg mb-3"
                    required autofocus autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false">

                <button type="submit" class="btn btn-primary btn-lg w-100">Consultar</button>
            </form>

            {{-- El JS muestra el botón solo si el navegador permite usar la cámara. --}}
            <button type="button" id="boton-escanear" class="btn btn-outline-primary btn-lg w-100 mt-3 d-none">Escanear con la cámara</button>
            <div id="aviso-escaner" class="alert alert-secondary mt-3 d-none" role="status"></div>
            <video id="video-escaner" class="w-100 mt-3 rounded border d-none" muted playsinline></video>
        </div>
    </div>
@endsection
