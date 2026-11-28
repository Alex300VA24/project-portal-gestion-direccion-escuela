{{-- Ícono SVG en línea de cada opción del menú lateral, por su clave. Decorativo: el nombre va en aria-label. --}}
<svg class="tz-i" viewBox="0 0 24 24" aria-hidden="true" focusable="false" data-icono="{{ $clave }}">
    @switch($clave)
        @case('inicio')
            <path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>
            @break
        @case('proyecto')
            <path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h6"/>
            @break
        @case('avances')
            <path d="M12 15V4"/><path d="m7 9 5-5 5 5"/><path d="M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4"/>
            @break
        @case('observaciones')
            <path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/><path d="M8.5 10.5h7M8.5 14h4"/>
            @break
        @case('proyectos')
            <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
            @break
        @case('sustentaciones')
            <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/><path d="m9 15 2 2 4-4"/>
            @break
        @case('panel')
            <rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>
            @break
        @case('resoluciones')
            <path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z"/><path d="M14 3v5h5"/><path d="m9 15 2 2 4-4"/>
            @break
        @case('rubrica')
            <rect x="4" y="3" width="16" height="18" rx="2"/><path d="m8 8 1.5 1.5L12 7"/><path d="M14 8.5h3"/><path d="m8 14 1.5 1.5L12 13"/><path d="M14 14.5h3"/>
            @break
        @case('actas')
            <rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1"/><path d="M9 10h6M9 14h6M9 18h3"/>
            @break
        @default
            <circle cx="12" cy="12" r="8"/><path d="M12 8v4l2.5 2.5"/>
    @endswitch
</svg>
