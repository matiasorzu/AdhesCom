{{-- Botón Volver y mensajes de la sesión: comunes al layout con sesión y al público. --}}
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
