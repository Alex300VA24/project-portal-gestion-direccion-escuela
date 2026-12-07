<x-empty-state :title="$titulo">
    @if (!empty($texto))<p>{{ $texto }}</p>@endif
</x-empty-state>
