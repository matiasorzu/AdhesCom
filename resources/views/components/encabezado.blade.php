@props(['titulo', 'subtitulo' => null])

{{-- Encabezado de página: título, subtítulo gris y, en el slot, las acciones a la derecha. --}}
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">{{ $titulo }}</h1>
        @if ($subtitulo)
            <p class="text-secondary mb-0">{{ $subtitulo }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="d-flex flex-wrap gap-2">{{ $slot }}</div>
    @endif
</div>
