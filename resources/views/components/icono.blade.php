@props(['nombre', 'tamano' => 20])

{{-- Íconos simples en SVG en línea: el proyecto no usa una librería de íconos. Son decorativos (aria-hidden). --}}
<svg xmlns="http://www.w3.org/2000/svg" width="{{ $tamano }}" height="{{ $tamano }}" viewBox="0 0 24 24" fill="none"
    stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"
    {{ $attributes->merge(['class' => 'flex-shrink-0']) }}>
    @switch($nombre)
        @case('panel')
            <path d="M3 10.5 12 3l9 7.5"/><path d="M5 9v12h14V9"/><path d="M10 21v-6h4v6"/>
            @break
        @case('adhesiones')
            <rect x="3" y="5" width="18" height="14" rx="2"/><path d="M8 5v14"/><path d="M12 10h5M12 14h3"/>
            @break
        @case('usuarios')
            <circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5.5 6.5-5.5s5.7 2 6.5 5.5"/><path d="M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.8c1.8.8 3 2.5 3.5 5.2"/>
            @break
        @case('reportes')
            <path d="M4 20V10M10 20V4M16 20v-7M21 20H3"/>
            @break
        @case('historial')
            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
            @break
        @case('tesoreria')
            <rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/><circle cx="16.5" cy="14.5" r="1.3"/>
            @break
        @case('retiro')
            <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3M21 14v.01M14 21h7v-4"/>
            @break
        @case('solicitudes')
            <path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>
            @break
        @case('marca')
            <path d="M4 8h16v11a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1z"/><path d="M8 8V6a4 4 0 0 1 8 0v2"/>
            @break
        @case('salir')
            <path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4M6 12h10"/>
            @break
        @case('menu')
            <path d="M4 7h16M4 12h16M4 17h16"/>
            @break
        @case('clave')
            <circle cx="8" cy="14" r="4"/><path d="M11 11l9-9M17 5l2 2M15 7l2 2"/>
            @break
    @endswitch
</svg>
