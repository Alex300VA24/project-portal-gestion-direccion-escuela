@unless(auth()->user()?->hasRole('profesor', 'web'))
<nav class="quality-segment gh-lectura-nav" aria-label="Consultas académicas">
    @php
        $enlaces = ['gestion-horarios.consulta-publicados'=>'Consulta de horarios','gestion-horarios.panel'=>'Panel de ambientes'];
    @endphp
    @foreach($enlaces as $ruta=>$etiqueta)
        <a href="{{ route($ruta) }}" @if(request()->routeIs($ruta, $ruta.'.legado')) aria-current="page" @endif>{{ $etiqueta }}</a>
    @endforeach
</nav>
@endunless
