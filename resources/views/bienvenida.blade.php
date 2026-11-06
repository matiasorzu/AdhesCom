@extends('layouts.app')

@section('titulo', 'Inicio')

@section('contenido')
    <section class="text-center py-3 py-md-5">
        <h1 class="display-6 fw-semibold">{{ config('app.name') }}</h1>
        <p class="lead col-lg-8 mx-auto">
            Prototipo de plataforma web para gestionar adhesiones comunitarias: actividades de recaudación
            en beneficio de una persona o de un grupo de la comunidad.
        </p>
        <p class="text-muted col-lg-8 mx-auto">Las adhesiones no son rifas ni juegos de azar.</p>

        <div class="d-flex flex-column flex-sm-row justify-content-center align-items-center gap-2 mt-4">
            <a href="{{ route('solicitudes.formulario') }}" class="btn btn-primary btn-lg">Solicitar alta de organización</a>
            @guest
                <a href="{{ route('login') }}" class="btn btn-link">Ingresar</a>
            @endguest
        </div>
    </section>

    <div class="alert alert-secondary text-center col-lg-8 mx-auto" role="note">
        Si querés colaborar con una adhesión, usá el enlace que te compartió la organización.
    </div>

    <section class="col-lg-8 mx-auto my-5">
        <h2 class="h4">Qué busca</h2>
        <p>
            Reemplazar los registros en papel y las planillas informales por un registro centralizado.
        </p>
        <p class="mb-0">
            Así se facilita la organización de cada adhesión, el seguimiento de los aportes, la trazabilidad
            de las operaciones y la transparencia hacia la comunidad.
        </p>
    </section>

    <section class="col-lg-10 mx-auto mb-5">
        <h2 class="h4 text-lg-center mb-3">Cómo funciona</h2>
        <ol class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-3 list-unstyled mb-0">
            @foreach ([
                ['Solicitud', 'La organización solicita su alta en la plataforma.'],
                ['Aprobación', 'El administrador de la plataforma revisa la solicitud y la aprueba.'],
                ['Adhesión', 'La organización crea su adhesión y comparte su enlace.'],
                ['Colaboración', 'El adherente compra desde ese enlace y retira con su código QR.'],
            ] as $numero => [$titulo, $texto])
                <li class="col">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <p class="text-primary fw-semibold mb-1">Paso {{ $numero + 1 }}</p>
                            <h3 class="h6">{{ $titulo }}</h3>
                            <p class="small mb-0">{{ $texto }}</p>
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    <footer class="border-top pt-3 text-center small text-muted">
        <p class="mb-1">Proyecto académico: Trabajo Final de Grado, Universidad Autónoma de Encarnación.</p>
        <p class="mb-0">{{ config('app.name') }} es un prototipo.</p>
    </footer>
@endsection
