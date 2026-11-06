@extends('layouts.app')

@section('titulo', 'Retiro')

@section('contenido')
    <div class="retiro mx-auto">
        <h1 class="h3 text-white mb-1">Validar QR de retiro</h1>
        <p class="sidebar-tenue mb-3">Escaneá el QR del comprador o ingresá el código a mano.</p>

        {{-- Resultado de la consulta: arriba, para verlo sin desplazarse en el celular. --}}
        @isset($rechazo)
            <div class="alert alert-{{ $color }} resultado-retiro" role="alert">
                <h2 class="h5 alert-heading">{{ $titulo }}</h2>
                <p class="mb-0">{{ $rechazo }}</p>
            </div>
        @endisset

        <div class="marco-escaner mb-3">
            <video id="video-escaner" class="w-100 rounded d-none" muted playsinline></video>
            <div class="text-center sidebar-tenue py-2">
                <x-icono nombre="retiro" :tamano="48" />
            </div>
            {{-- El JS muestra el botón solo si el navegador permite usar la cámara. --}}
            <button type="button" id="boton-escanear" class="btn btn-light btn-lg w-100 mt-2 d-none">Escanear con la cámara</button>
            <div id="aviso-escaner" class="alert alert-secondary mt-3 mb-0 d-none" role="status"></div>
        </div>

        <form method="POST" action="{{ route('retiro.consultar') }}" class="tarjeta p-3">
            @csrf

            <label for="codigo" class="form-label">Código del QR</label>
            {{-- Sin autocapitalizar ni autocorregir: el código distingue mayúsculas y minúsculas. --}}
            <input type="text" name="codigo" id="codigo" class="form-control form-control-lg mb-3"
                required autofocus autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false">

            <button type="submit" class="btn btn-primary btn-lg w-100">Consultar</button>
        </form>
    </div>
@endsection
