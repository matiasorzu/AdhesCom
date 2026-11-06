<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">
    @php
        // Enlaces del menú: [ruta, patrón de rutas activas, texto, ícono]. Sin sesión, las secciones públicas.
        $enlaces = auth()->guest()
            ? [
                ['inicio', 'inicio', 'Inicio', 'panel'],
                ['solicitudes.formulario', 'solicitudes.*', 'Registrar organización', 'solicitudes'],
            ]
            : [['panel', 'panel', 'Mi panel', 'panel'], ...match (auth()->user()->rol) {
                \App\Enums\Rol::AdministradorOrganizacion => [
                    ['adhesiones.index', 'adhesiones.*', 'Adhesiones', 'adhesiones'],
                    ['usuarios.index', 'usuarios.*', 'Usuarios', 'usuarios'],
                    ['reportes.adherentes', 'reportes.*', 'Reporte por adherente', 'reportes'],
                    ['bitacora.index', 'bitacora.*', 'Historial', 'historial'],
                ],
                \App\Enums\Rol::Tesorero => [
                    ['tesoreria.index', 'tesoreria.*', 'Tesorería', 'tesoreria'],
                    ['adhesiones.index', 'adhesiones.*', 'Adhesiones', 'adhesiones'],
                ],
                \App\Enums\Rol::EncargadoRetiro => [
                    ['retiro.formulario', 'retiro.*', 'Retiro', 'retiro'],
                ],
                \App\Enums\Rol::AdministradorPlataforma => [
                    ['plataforma.solicitudes', 'plataforma.solicitud*', 'Solicitudes', 'solicitudes'],
                    ['plataforma.bitacora', 'plataforma.bitacora', 'Historial', 'historial'],
                ],
            }];
    @endphp

    @auth
        {{-- Con sesión: menú lateral oscuro. En pantallas chicas se apila arriba y los enlaces se pliegan. --}}
        <div class="d-lg-flex min-vh-100">
            <aside class="sidebar d-flex flex-column flex-shrink-0 p-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="sidebar-logo"><x-icono nombre="marca" /></span>
                    <div class="lh-sm flex-grow-1 overflow-hidden">
                        {{-- La marca lleva siempre a la página principal; el panel tiene su propio enlace. --}}
                        <a class="sidebar-marca" href="{{ route('inicio') }}">{{ config('app.name') }}</a>
                        @if (auth()->user()->organizacion)
                            <div class="small sidebar-tenue text-truncate">{{ auth()->user()->organizacion->nombre }}</div>
                        @endif
                    </div>
                    <button class="btn btn-outline-light sidebar-boton-menu d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#menu-principal"
                        aria-controls="menu-principal" aria-expanded="false" aria-label="Abrir el menú">
                        <x-icono nombre="menu" />
                    </button>
                </div>

                <div class="collapse d-lg-flex flex-column flex-grow-1 mt-3" id="menu-principal">
                    <nav aria-label="Menú principal">
                        <ul class="nav flex-column gap-1">
                            @foreach ($enlaces as [$ruta, $activa, $texto, $icono])
                                <li class="nav-item">
                                    <a @class(['nav-link', 'active' => request()->routeIs($activa)]) href="{{ route($ruta) }}"
                                        @if (request()->routeIs($activa)) aria-current="page" @endif><x-icono :nombre="$icono" /> {{ $texto }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>

                    <div class="mt-4 mt-lg-auto pt-3 border-top sidebar-separador">
                        <div class="fw-semibold text-white text-truncate">{{ auth()->user()->name }}</div>
                        <div class="small sidebar-tenue mb-2">{{ auth()->user()->rol->etiqueta() }}</div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('password.cambiar') }}" class="btn btn-sm btn-outline-light sidebar-boton"><x-icono nombre="clave" :tamano="16" /> Cambiar contraseña</a>
                            <form method="POST" action="{{ route('logout') }}" class="m-0">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-light sidebar-boton"><x-icono nombre="salir" :tamano="16" /> Cerrar sesión</button>
                            </form>
                        </div>
                    </div>
                </div>
            </aside>

            <main @class(['contenido flex-grow-1', 'contenido--oscuro' => request()->routeIs('retiro.*')])>
                @include('layouts._mensajes')
                @yield('contenido')
            </main>
        </div>
    @else
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
            <div class="container">
                {{-- La marca lleva siempre a la página principal. --}}
                <a class="navbar-brand fw-semibold" href="{{ route('inicio') }}">{{ config('app.name') }}</a>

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
                        <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm">Iniciar sesión</a>
                    </div>
                </div>
            </div>
        </nav>

        <main class="container py-4">
            @include('layouts._mensajes')
            @yield('contenido')
        </main>
    @endauth
</body>
</html>
