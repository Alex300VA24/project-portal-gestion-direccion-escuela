@props(['name', 'size' => 19])

@php
    $path = match ($name) {
        'home' => 'M3 11l9-7 9 7M5 10v10h5v-6h4v6h5V10',
        'modules' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
        'help' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20ZM9.5 9a2.5 2.5 0 1 1 4 2c-1 .7-1.5 1-1.5 2.5M12 17h.01',
        'profile' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21v-1a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v1',
        'logout' => 'M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4M9 12h12m-5-5 5 5-5 5',
        'accessibility' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20ZM12 6h.01M7 9l5 1 5-1m-5 1v4m0 0-3 4m3-4 3 4',
        'bell' => 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4',
        'book' => 'M3 5h6a3 3 0 0 1 3 3v12a2 2 0 0 0-2-2H3zM21 5h-6a3 3 0 0 0-3 3v12a2 2 0 0 1 2-2h7z',
        'close' => 'm6 6 12 12M18 6 6 18',
        'check' => 'm5 12 4 4L19 6',
        'reset' => 'M3 11a9 9 0 1 1 2.6 7.4M3 4v7h7',
        'lock' => 'M6 10h12a1 1 0 0 1 1 1v9H5v-9a1 1 0 0 1 1-1ZM8 10V7a4 4 0 0 1 8 0v3M12 14v2',
        'switch' => 'M4 7h15m-4-4 4 4-4 4M20 17H5m4 4-4-4 4-4',
        'arrow' => 'M5 12h14m-6-6 6 6-6 6',
        'chevron' => 'm6 9 6 6 6-6',
    };
@endphp

<x-portal.module-icon :d="$path" :size="$size" {{ $attributes }} />
