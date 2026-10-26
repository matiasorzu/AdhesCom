@extends('layouts.app')

@section('titulo', 'Solicitud enviada')

@section('contenido')
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="alert alert-success" role="status">
                <h1 class="h4 alert-heading">Solicitud enviada</h1>
                <p>Tu solicitud quedó pendiente de revisión.</p>
                <p class="mb-0">Si es aprobada, vas a recibir por correo los datos para iniciar sesión en un plazo aproximado de 24 horas.</p>
            </div>

            <a href="{{ url('/') }}" class="btn btn-outline-primary">Volver al inicio</a>
        </div>
    </div>
@endsection
