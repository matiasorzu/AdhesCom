<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            {{-- La marca lleva siempre a las adhesiones disponibles; el panel tiene su propio enlace. --}}
            <a class="navbar-brand fw-semibold" href="{{ route('inicio') }}">{{ config('app.name') }}</a>

            @php
                // Enlaces del menú: [ruta, patrón de rutas activas, texto]. Sin sesión, las secciones públicas.
                $enlaces = auth()->guest()
                    ? [
                        ['inicio', 'inicio', 'Adhesiones disponibles'],
                        ['solicitudes.formulario', 'solicitudes.*', 'Registrar organización'],
                    ]
                    : [['panel', 'panel', 'Mi panel'], ...match (auth()->user()->rol) {
                        \App\Enums\Rol::AdministradorOrganizacion => [
                            ['adhesiones.index', 'adhesiones.*', 'Adhesiones'],
                            ['usuarios.index', 'usuarios.*', 'Usuarios'],
                            ['reportes.adherentes', 'reportes.*', 'Reporte por adherente'],
                            ['bitacora.index', 'bitacora.*', 'Historial'],
                        ],
                        \App\Enums\Rol::Tesorero => [
                            ['tesoreria.index', 'tesoreria.*', 'Tesorería'],
                            ['adhesiones.index', 'adhesiones.*', 'Adhesiones'],
                        ],
                        \App\Enums\Rol::EncargadoRetiro => [
                            ['retiro.formulario', 'retiro.*', 'Retiro'],
                        ],
                        \App\Enums\Rol::AdministradorPlataforma => [
                            ['plataforma.solicitudes', 'plataforma.solicitud*', 'Solicitudes'],
                            ['plataforma.bitacora', 'plataforma.bitacora', 'Historial'],
                        ],
                    }];
            @endphp

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu-principal"
                aria-controls="menu-principal" aria-expanded="false" aria-label="Abrir el menú">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="menu-principal">
                <ul class="navbar-nav me-auto">
                    @foreach ($enlaces as [$ruta, $activa, $texto])
                        <li class="nav-item">
                            <a @class(['nav-link', 'active' => request()->routeIs($activa)]) href="{{ route($ruta) }}"
                                @if (request()->routeIs($activa)) aria-current="page" @endif>{{ $texto }}</a>
                        </li>
                    @endforeach
                </ul>

                <div class="d-flex flex-wrap align-items-center gap-2 py-2 py-lg-0">
                    @auth
                        <span class="navbar-text text-white">
                            {{ auth()->user()->name }}
                            <span class="badge bg-light text-primary">{{ auth()->user()->rol->etiqueta() }}</span>
                        </span>
                        <a href="{{ route('password.cambiar') }}" class="btn btn-link btn-sm link-light">Cambiar contraseña</a>
                        <form method="POST" action="{{ route('logout') }}" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-outline-light btn-sm">Cerrar sesión</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm">Iniciar sesión</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <main class="container py-4">
        @unless (request()->routeIs('inicio'))
            {{-- Retrocede en el historial del navegador; el href es el respaldo si se entró desde fuera del sitio. --}}
            <a href="{{ auth()->check() ? route('panel') : route('inicio') }}" class="btn btn-outline-secondary btn-sm mb-3" id="boton-volver">&larr; Volver</a>
            <script>
                document.getElementById('boton-volver').addEventListener('click', function (evento) {
                    // Un enlace a la página anterior sumaría una entrada al historial y alternaría entre dos páginas.
                    if (history.length > 1 && document.referrer && new URL(document.referrer).origin === location.origin) {
                        evento.preventDefault();
                        history.back();
                    }
                });
            </script>
        @endunless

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
