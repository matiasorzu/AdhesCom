<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="{{ url('/') }}">{{ config('app.name') }}</a>

            @auth
                <div class="d-flex flex-wrap align-items-center gap-3">
                    @if (auth()->user()->rol === \App\Enums\Rol::AdministradorOrganizacion)
                        <a class="nav-link text-white" href="{{ route('usuarios.index') }}">Usuarios</a>
                        <a class="nav-link text-white" href="{{ route('reportes.adherentes') }}">Reporte por adherente</a>
                        <a class="nav-link text-white" href="{{ route('bitacora.index') }}">Historial</a>
                    @elseif (auth()->user()->rol === \App\Enums\Rol::AdministradorPlataforma)
                        <a class="nav-link text-white" href="{{ route('plataforma.bitacora') }}">Historial</a>
                    @endif
                    <span class="navbar-text text-white">
                        {{ auth()->user()->name }}
                        <span class="badge bg-light text-primary">{{ auth()->user()->rol->etiqueta() }}</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-light btn-sm">Cerrar sesión</button>
                    </form>
                </div>
            @endauth
        </div>
    </nav>

    <main class="container py-4">
        @if (session('exito'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('exito') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <p class="mb-2">Revisá los siguientes errores:</p>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('contenido')
    </main>
</body>
</html>
