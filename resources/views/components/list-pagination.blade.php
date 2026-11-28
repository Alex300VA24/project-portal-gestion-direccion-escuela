@props(['page', 'label', 'anchor' => null])

@if ($page->hasPages())
    @if ($anchor)
        @php $page->fragment($anchor); @endphp
    @endif
    <nav class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm" aria-label="Paginación de {{ $label }}">
        <p>Página {{ $page->currentPage() }} de {{ $page->lastPage() }} · {{ $page->total() }} registros</p>
        <div class="flex flex-wrap items-center gap-2">
            @if ($page->previousPageUrl())
                <a class="inline-flex min-h-11 items-center rounded-lg border border-current px-3 font-semibold hover:underline focus-visible:outline-2 focus-visible:outline-offset-2" href="{{ $page->previousPageUrl() }}" rel="prev">Anterior</a>
            @endif
            @if ($page->nextPageUrl())
                <a class="inline-flex min-h-11 items-center rounded-lg border border-current px-3 font-semibold hover:underline focus-visible:outline-2 focus-visible:outline-offset-2" href="{{ $page->nextPageUrl() }}" rel="next">Siguiente</a>
            @endif
            @if ($page->currentPage() > $page->lastPage())
                <a class="inline-flex min-h-11 items-center rounded-lg border border-current px-3 font-semibold hover:underline focus-visible:outline-2 focus-visible:outline-offset-2" href="{{ $page->url($page->lastPage()) }}">Última página</a>
            @endif
        </div>
    </nav>
@endif
