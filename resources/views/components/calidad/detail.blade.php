{{-- Detalle largo en diálogo nativo. Uso: <x-calidad.detail title="…" eyebrow="…" icon="info" label="Ver detalle">…</x-calidad.detail> --}}
@props(['title', 'eyebrow' => null, 'icon' => 'info', 'label' => 'Ver detalle', 'compact' => false])
@php $dialogId = 'detail-'.\Illuminate\Support\Str::random(8); @endphp
<button type="button" @class(['q-detail-btn', 'is-compact' => $compact]) data-detail-open="{{ $dialogId }}" aria-haspopup="dialog" @if ($compact) aria-label="{{ $label }}: {{ $title }}" title="{{ $label }}" @endif>
    <x-calidad.icon :name="$icon" />@unless ($compact)<span>{{ $label }}</span>@endunless
</button>
<dialog id="{{ $dialogId }}" class="q-detail" aria-labelledby="{{ $dialogId }}-t">
    <div class="q-detail-panel">
        <header>
            <div>@if ($eyebrow)<span class="quality-eyebrow">{{ $eyebrow }}</span>@endif<h2 id="{{ $dialogId }}-t">{{ $title }}</h2></div>
            <button type="button" class="quality-icon-button" data-detail-close aria-label="Cerrar"><x-calidad.icon name="close" /></button>
        </header>
        <div class="q-detail-body">{{ $slot }}</div>
    </div>
</dialog>
