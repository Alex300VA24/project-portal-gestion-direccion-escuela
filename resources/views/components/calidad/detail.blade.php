{{-- Detalle largo en diálogo nativo. `eyebrow` se conserva por compatibilidad y se muestra como contexto. --}}
@props(['title', 'eyebrow' => null, 'icon' => 'info', 'label' => 'Ver detalle', 'compact' => false])
@php $dialogId = 'detail-'.\Illuminate\Support\Str::random(8); @endphp
<button type="button" @class(['q-detail-btn', 'is-compact' => $compact]) data-detail-open="{{ $dialogId }}" aria-haspopup="dialog" @if ($compact) aria-label="{{ $label }}: {{ $title }}" title="{{ $label }}" @endif>
    <x-calidad.icon :name="$icon" />@unless ($compact)<span>{{ $label }}</span>@endunless
</button>
<dialog id="{{ $dialogId }}" class="q-detail" aria-labelledby="{{ $dialogId }}-t">
    <div class="q-detail-panel">
        <header>
            <div class="q-detail-title">
                <h2 id="{{ $dialogId }}-t">{{ $title }}</h2>
                @if ($eyebrow)<span class="q-detail-context">{{ $eyebrow }}</span>@endif
            </div>
            <button type="button" class="quality-icon-button" data-detail-close aria-label="Cerrar {{ $title }}" title="Cerrar"><x-calidad.icon name="close" /></button>
        </header>
        <div class="q-detail-body">{{ $slot }}</div>
        <footer><button type="button" class="quality-button-secondary" data-detail-close>Cerrar</button></footer>
    </div>
</dialog>
