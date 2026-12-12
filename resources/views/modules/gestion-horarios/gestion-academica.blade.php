<div class="quality-page gh-ui gh-interface-page" x-data="{
    borrador: {}, guardando: false, fallo: false,
    pendiente() { return Object.keys(this.borrador).length > 0; },
    editar(clave, valor, original) {
        if (valor === original) delete this.borrador[clave];
        else this.borrador[clave] = valor;
        this.fallo = false;
    },
    async guardar() {
        if (this.guardando) return false;
        if (!this.pendiente()) return true;
        this.guardando = true; this.fallo = false;
        try {
            const ok = await $wire.guardarBorradorDemanda({...this.borrador});
            if (ok !== true) { this.fallo = true; return false; }
            this.borrador = {}; return true;
        } catch (e) { this.fallo = true; return false; }
        finally { this.guardando = false; }
    },
    async cambiar(campo, valor, elemento = null) {
        if (!await this.guardar()) { if (elemento) elemento.value = String($wire[campo]); return; }
        await $wire.$set(campo, valor);
    },
    async salir(evento) {
        if (!this.pendiente() || evento.defaultPrevented || evento.button !== 0 || evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;
        const enlace = evento.target.closest('a[href]');
        if (!enlace || enlace.target && enlace.target !== '_self' || enlace.hasAttribute('download')) return;
        const url = new URL(enlace.href, window.location.href);
        if (url.origin !== window.location.origin || (url.pathname === location.pathname && url.search === location.search && url.hash)) return;
        evento.preventDefault(); evento.stopImmediatePropagation();
        if (await this.guardar()) window.location.assign(url.href);
    }
}" x-on:click.window.capture="salir($event)" x-on:beforeunload.window="if (pendiente() || guardando) { $event.preventDefault(); $event.returnValue = ''; }">

@include('modules.gestion-horarios.ui-estilos')
<style>
.gh-ui .gh-plan-context {grid-template-columns:minmax(0,2fr) minmax(0,1fr) minmax(0,1fr);gap:.75rem;margin:.75rem 0;}
.gh-ui .gh-plan-etapas {gap:.4rem;margin:.75rem 0;}
.gh-ui .gh-plan-etapas button[aria-current="step"] {background:var(--gh-ui-navy);border-color:var(--gh-ui-navy);color:#fff;}
.gh-ui .gh-plan-empty {padding:1rem;margin:.75rem 0;border:1px solid var(--gh-ui-border);border-radius:10px;background:var(--gh-ui-surface);color:var(--gh-ui-muted);}
@@media(max-width:800px){.gh-ui .gh-plan-context{grid-template-columns:minmax(0,1fr);}}
.gh-ui .gh-section-actions{display:flex;align-items:flex-end;flex-wrap:wrap;gap:.65rem;margin:.85rem 0;}
.gh-ui .gh-section-actions label,.gh-ui .gh-section-edit label{display:flex;flex-direction:column;gap:.3rem;min-width:0;}
.gh-ui .gh-section-chips{display:flex;flex-wrap:wrap;gap:.45rem;}
.gh-ui .gh-section-chip{display:inline-flex;align-items:center;gap:.45rem;padding:.55rem .75rem;white-space:nowrap;}
.gh-ui .gh-section-edit{display:flex;flex-wrap:wrap;gap:.75rem;align-items:flex-end;margin:1rem 0;padding:1rem;}
.gh-ui .gh-sections-empty{text-align:center;padding:2rem 1rem;}
.gh-ui .gh-sections-empty>svg{width:32px;height:32px;margin:0 auto .5rem;}
.gh-ui .gh-sections-empty p{margin:.6rem 0 1rem;}
.gh-ui [x-cloak]{display:none!important;}
.gh-ui .gh-demanda-modal{width:min(30rem,calc(100% - 2rem));padding:1.5rem;box-sizing:border-box;box-shadow:0 18px 60px #10213933;}
.gh-ui .gh-demanda-modal h2{margin-top:0;}
.gh-ui .gh-demanda-modal .gh-ui-actions{justify-content:flex-end;gap:.6rem;margin-top:1.25rem;}
.gh-ui .gh-plan-title{margin:1rem 0;font-size:2rem;line-height:1.2;}
.gh-ui .quality-panel{padding:1rem;box-sizing:border-box;margin:.8rem 0;}
.gh-ui .quality-panel h2{display:flex;align-items:center;gap:.5rem;}
.gh-ui .gh-section-actions,.gh-ui .gh-plan-form{display:flex!important;flex-wrap:wrap;align-items:flex-end!important;gap:.8rem;}
.gh-ui .gh-section-actions>label,.gh-ui .gh-plan-form>label{display:flex!important;flex-direction:column;align-items:stretch;gap:.3rem;flex:1 1 180px;max-width:340px;}
.gh-ui .gh-section-actions select,.gh-ui .gh-plan-form select,.gh-ui .gh-section-actions input,.gh-ui .gh-plan-form input{height:42px!important;min-height:42px!important;max-height:42px!important;width:100%;box-sizing:border-box;margin:0!important;}
.gh-ui .gh-section-actions select.gh-copy-destinations{height:100px!important;max-height:100px!important;}
.gh-ui .gh-plan-context select{height:42px!important;min-height:42px!important;max-height:42px!important;}
.gh-ui .gh-assign-group{border:1px solid var(--gh-ui-border);border-radius:8px;margin:.6rem 0;padding:.6rem;}
.gh-ui .gh-assign-group summary{cursor:pointer;padding:.5rem;}
.gh-ui .gh-assign-group summary label{display:inline-flex;align-items:center;gap:.45rem;}
.gh-ui .gh-assign-group table{width:100%;}
.gh-ui .gh-assign-toolbar{position:sticky;top:0;z-index:2;background:var(--gh-ui-surface);padding:.5rem 0;}
 .gh-ui .gh-asig-layout{display:grid;grid-template-columns:minmax(220px,1fr) minmax(0,2fr);gap:1rem;align-items:start}.gh-ui .gh-asig-cursos{display:grid;gap:.4rem;max-height:65vh;overflow:auto}.gh-ui .gh-asig-curso{display:block;text-align:left;padding:.7rem;white-space:normal}.gh-ui .gh-asig-curso small,.gh-ui .gh-asig-actividad small{display:block;color:var(--gh-ui-muted);margin-top:.25rem}.gh-ui .gh-asig-curso[aria-pressed=true],.gh-ui .gh-asig-tabs button[aria-pressed=true]{background:var(--gh-ui-navy);color:white}.gh-ui .gh-asig-curso[aria-pressed=true] small{color:white}.gh-ui .gh-asig-tabs{display:flex;flex-wrap:wrap;gap:.4rem}.gh-ui .gh-asig-actividad{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.5fr);align-items:center;gap:.8rem;padding:.8rem 0;border-bottom:1px solid var(--gh-ui-border)}.gh-ui .gh-asig-actividad select{width:100%;height:42px!important;min-height:42px!important;max-height:42px!important}@@media(max-width:800px){.gh-ui .gh-asig-layout,.gh-ui .gh-asig-actividad{grid-template-columns:1fr}.gh-ui .gh-asig-cursos{max-height:18rem}}

.gh-ui .gh-asig-cursos{display:flex;flex-direction:column;align-items:stretch;min-width:0;padding-right:.4rem;}
.gh-ui .gh-asig-cursos button.gh-asig-curso{display:flex!important;flex-direction:column!important;align-items:flex-start!important;justify-content:center!important;text-align:left!important;width:100%;min-width:0;min-height:64px;height:auto!important;gap:.2rem;padding:.65rem .8rem!important;white-space:normal!important;box-sizing:border-box;}
.gh-ui .gh-asig-curso strong,.gh-ui .gh-asig-curso small{display:block!important;width:100%;text-align:left;overflow-wrap:anywhere;line-height:1.35;margin:0!important;}
.gh-ui .gh-asig-detalle{min-width:0;}
.gh-ui .gh-asig-actividad select{min-width:0;}
</style>

@include('modules.gestion-horarios.ruta-interfaz',['actual'=>'PlanificaciÃ³n acadÃ©mica'])
<h1 class="gh-plan-title">PlanificaciÃ³n acadÃ©mica</h1>
<div class="gh-ui-context gh-plan-context">
<label>Plan de estudios<select class="quality-select" x-on:change="cambiar('plan', $event.target.value, $event.target)" x-bind:disabled="guardando" wire:loading.attr="disabled">
<option value="" @selected($plan==='')>Seleccione plan</option>
@foreach($planes as $p)
<option value="{{ $p->id_plan }}" @selected((string)$p->id_plan===$plan)>{{ $p->nombre }}</option>
@endforeach
</select>
</label>
<label>Periodo acadÃ©mico<select class="quality-select" x-on:change="cambiar('periodo', $event.target.value, $event.target)" x-bind:disabled="guardando" wire:loading.attr="disabled">
<option value="" @selected($periodo==='')>Seleccione periodo</option>
@foreach($periodos as $p)
<option value="{{ $p->id_periodo }}" @selected((string)$p->id_periodo===$periodo)>{{ $p->codigo }}</option>
@endforeach
</select>
</label>
<label>Sede<select aria-label="Sede" class="quality-select" x-on:change="cambiar('sede', $event.target.value, $event.target)" x-bind:disabled="guardando" wire:loading.attr="disabled">
@foreach(\App\Modules\GestionHorarios\Services\PlanificacionSedes::SEDES as $id=>$nombre)
<option value="{{ $id }}" @selected($id===$sede)>{{ $nombre }}</option>
@endforeach
</select>
</label>
</div>
<nav class="gh-ui-actions gh-plan-etapas" aria-label="Etapas acadÃ©micas">
@foreach(['vacantes'=>'Demanda acadÃ©mica','secciones'=>'Secciones y grupos','asignacion'=>'AsignaciÃ³n docente','disponibilidad'=>'Disponibilidad docente','restricciones'=>'Restricciones','horarios'=>'Horarios y publicaciÃ³n'] as $id=>$titulo)
<button type="button" class="institutional-secondary" x-on:click="cambiar('etapa', '{{ $id }}')" x-bind:disabled="guardando" wire:loading.attr="disabled"
@if($etapa===$id)
 aria-current="step"
@endif
>@include('modules.gestion-horarios.icono-interfaz',['icono'=>['vacantes'=>'plan','secciones'=>'sections','asignacion'=>'teachers','disponibilidad'=>'availability','restricciones'=>'rules','horarios'=>'published'][$id]]) {{ $titulo }}</button>
@endforeach

</nav>

@foreach($errors->all() as $error)
<p role="alert" class="quality-alert">{{ $error }}</p>
@endforeach


@if($mensaje)
<p role="status">{{ $mensaje }}</p>
@endif

<p wire:loading role="status">Procesando cambiosâ€¦</p>

@if($periodo!=='' && $plan!=='')


@if($etapa==='vacantes')

<label>Tipo de oferta<select x-on:change="cambiar('ofertaTipo', $event.target.value, $event.target)" x-bind:disabled="guardando" wire:loading.attr="disabled"><option value="REGULAR" @selected($ofertaTipo==='REGULAR')>Regular</option><option value="REPETICION" @selected($ofertaTipo==='REPETICION')>RepeticiÃ³n</option></select></label>
<section class="quality-panel" wire:key="filtros-demanda-{{ $periodo }}-{{ $plan }}-{{ $sede }}-{{ $ofertaTipo }}" x-data="{ cicloLocal: '', buscarLocal: '', normalizar(texto) { return String(texto).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim(); } }">
<h2>Demanda acadÃ©mica Â· {{ \App\Modules\GestionHorarios\Services\PlanificacionSedes::SEDES[$sede] }}</h2>
<p>PrematrÃ­cula aÃºn no identifica la sede. Registre la demanda correspondiente a esta sede.</p>
<p>Demanda registrada: {{ array_sum(array_map(fn($v)=>(int)($v['demanda']?:0),$filas)) }} Â· Cursos con demanda: {{ count(array_filter($filas, fn($v)=>(int)($v['demanda']??0)>0)) }}</p>
<div class="gh-ui-actions">
<label>Ciclo <select class="quality-select" x-model="cicloLocal"><option value="">Todos los ciclos</option>@foreach($cursos->pluck('ciclo')->unique()->sort() as $cicloCurso)<option value="{{ $cicloCurso }}">Ciclo {{ $cicloCurso }}</option>@endforeach</select></label>
<label>Buscar curso <input type="search" x-model="buscarLocal" placeholder="CÃ³digo o nombre"></label>
<div x-data="{ enviando: false }" wire:key="confirmar-dimensionamiento-{{ $periodo }}-{{ $plan }}-{{ $sede }}-{{ $ofertaTipo }}">
<button type="button" class="institutional-primary" wire:loading.attr="disabled" x-on:click="$refs.confirmacion.showModal()">Crear o recalcular secciones</button>
<dialog x-ref="confirmacion" class="gh-demanda-modal" aria-labelledby="gh-dimensionar-titulo" aria-describedby="gh-dimensionar-descripcion" x-on:cancel="if (enviando) $event.preventDefault()">
<h2 id="gh-dimensionar-titulo">Generar secciones</h2>
<p class="gh-ui-muted">{{ \App\Modules\GestionHorarios\Services\PlanificacionSedes::SEDES[$sede] }}</p>
<p id="gh-dimensionar-descripcion">Se calcularÃ¡n las secciones y grupos de laboratorio de la oferta actual. Las propuestas anteriores requerirÃ¡n una nueva validaciÃ³n.</p>
<div class="gh-ui-actions">
<button type="button" class="institutional-secondary" autofocus x-bind:disabled="enviando" x-on:click="$refs.confirmacion.close()">Cancelar</button>
<button type="button" class="institutional-primary" x-bind:disabled="enviando" x-on:click="enviando = true; try { if (await guardar()) await $wire.dimensionar(); } finally { enviando = false; if ($refs.confirmacion?.open) $refs.confirmacion.close(); }" x-text="enviando ? 'Generandoâ€¦' : 'Confirmar generaciÃ³n'">Confirmar generaciÃ³n</button>
</div>
</dialog>
</div>
</div>
<p class="gh-ui-muted">La demanda se guarda al continuar. Ingrese 0 para retirar una demanda.</p>
<p x-cloak x-show="pendiente() && !guardando" role="status">Cambios pendientes de guardar.</p><p x-cloak x-show="guardando" role="status">Guardando demandaâ€¦</p><p x-cloak x-show="fallo" role="alert">No se guardaron los cambios. Revise los datos y vuelva a continuar.</p>
@if($cursos->isEmpty())<p class="gh-plan-empty" role="status">No hay cursos registrados en el plan seleccionado.</p>@else
<div class="quality-table-wrap"><table class="quality-table"><thead><tr><th>Curso</th><th>Ciclo</th><th>Demanda estimada</th>@if($ofertaTipo==='REPETICION')<th>Ciclo asistente</th>@endif</tr></thead><tbody>
@foreach($cursos as $c)
<tr x-show="(!cicloLocal || cicloLocal === $el.dataset.ciclo) && normalizar($el.dataset.curso).includes(normalizar(buscarLocal))" data-ciclo="{{ $c->ciclo }}" data-curso="{{ $c->codigo }} {{ $c->nombre }}" wire:key="demanda-{{ $periodo }}-{{ $plan }}-{{ $sede }}-{{ $ofertaTipo }}-{{ $c->id_curso_plan }}">
<td>{{ $c->codigo }} Â· {{ $c->nombre }}</td><td>{{ $c->ciclo }}</td>
<td><input type="number" min="0" step="1" value="{{ $filas[$c->id_curso_plan]['demanda'] ?? '' }}" data-original="{{ $filas[$c->id_curso_plan]['demanda'] ?? '' }}" data-gh-demanda-campo="{{ $c->id_curso_plan }}.demanda" x-bind:value="borrador[$el.dataset.ghDemandaCampo] ?? $el.dataset.original" x-on:input="editar($el.dataset.ghDemandaCampo, $el.value, $el.dataset.original)" x-bind:disabled="guardando" wire:loading.attr="disabled" aria-label="Demanda {{ $c->codigo }}"></td>
@if($ofertaTipo==='REPETICION')<td><input type="number" min="1" max="10" value="{{ $filas[$c->id_curso_plan]['ciclo_asistente'] ?? '' }}" data-original="{{ $filas[$c->id_curso_plan]['ciclo_asistente'] ?? '' }}" data-gh-demanda-campo="{{ $c->id_curso_plan }}.ciclo_asistente" x-bind:value="borrador[$el.dataset.ghDemandaCampo] ?? $el.dataset.original" x-on:input="editar($el.dataset.ghDemandaCampo, $el.value, $el.dataset.original)" x-bind:disabled="guardando" wire:loading.attr="disabled" aria-label="Ciclo asistente {{ $c->codigo }}"></td>@endif
</tr>
@endforeach
</tbody></table></div>
@endif
</section>

@elseif(in_array($etapa,['secciones','asignacion']))
@php($seccionesSede = $secciones->where('sede',$sede)->values())
@php($actividadesSede = $actividades->filter(fn($a) => $seccionesSede->contains('id',$a->seccion))->values())
@if($seccionesSede->isEmpty())
<section class="quality-panel gh-sections-empty" role="status">
@include('modules.gestion-horarios.icono-interfaz',['icono'=>'sections'])
<h2>No hay secciones generadas</h2>
<p>Registre la demanda acadÃ©mica y genere las secciones de {{ \App\Modules\GestionHorarios\Services\PlanificacionSedes::SEDES[$sede] }}.</p>
<button type="button" class="institutional-primary" x-on:click="cambiar('etapa','vacantes')">Ir a demanda acadÃ©mica</button>
</section>
@elseif($etapa==='secciones')
<section class="quality-panel gh-sections-panel" wire:key="secciones-consulta-{{ $periodo }}-{{ $plan }}-{{ $sede }}" x-data="{ cicloLocal:'', buscarLocal:'', normalizar(v){return String(v).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim();}, coincide(el){return (!this.cicloLocal || el.dataset.ciclo===this.cicloLocal) && this.normalizar(el.dataset.curso).includes(this.normalizar(this.buscarLocal));} }">
<h2>@include('modules.gestion-horarios.icono-interfaz',['icono'=>'sections']) Secciones acadÃ©micas</h2>
<p class="gh-ui-muted">{{ \App\Modules\GestionHorarios\Services\PlanificacionSedes::SEDES[$sede] }} Â· {{ $seccionesSede->pluck('id_curso_plan')->unique()->count() }} cursos Â· {{ $seccionesSede->count() }} secciones Â· {{ $seccionesSede->sum('poblacion') }} inscripciones estimadas</p>
<div class="gh-ui-actions gh-section-actions">
<label>Ciclo<select class="quality-select" x-model="cicloLocal"><option value="">Todos los ciclos</option>@foreach($seccionesSede->pluck('ciclo')->unique()->sort() as $c)<option value="{{ $c }}">Ciclo {{ $c }}</option>@endforeach</select></label>
<label>Buscar curso<input type="search" x-model="buscarLocal" placeholder="Nombre del curso"></label>
</div>
@if($seccionEditar)
<fieldset class="gh-section-edit">
<legend>Editar secciÃ³n</legend>
<label>CÃ³digo<input wire:model="codigoEditar">
</label>
<label>Estudiantes<input type="number" min="1" wire:model="poblacionEditar">
</label>
<label>Capacidad<input type="number" min="1" wire:model="capacidadEditar">
</label>
<div class="gh-ui-actions"><button type="button" class="institutional-secondary" wire:click="$set('seccionEditar', '')">Cancelar</button><button type="button" class="institutional-primary" wire:click="guardarSeccion">Guardar secciÃ³n</button></div>
</fieldset>
@endif


<div class="quality-table-wrap"><table class="quality-table gh-section-summary"><thead><tr><th>Ciclo</th><th>Curso</th><th>Estudiantes</th><th>Secciones y grupos</th></tr></thead><tbody>
@foreach($seccionesSede->sortBy('nombre')->sortBy('ciclo')->groupBy(fn($s)=>$s->id_curso_plan.'-'.$s->tipo) as $grupo)
@php($curso = $grupo->first())
<tr data-ciclo="{{ $curso->ciclo }}" data-curso="{{ $curso->nombre }}" x-show="coincide($el)" wire:key="resumen-seccion-{{ $curso->id_curso_plan }}-{{ $curso->tipo }}">
<td>{{ $curso->ciclo }}</td><td>{{ $curso->nombre }} @if($curso->tipo==='REPETICION')<small class="gh-ui-muted">Â· RepeticiÃ³n</small>@endif</td><td>{{ $grupo->sum('poblacion') }}</td>
<td><div class="gh-section-chips">@foreach($grupo->sortBy('codigo') as $s)
<button type="button" class="institutional-secondary gh-section-chip" wire:click="editarSeccion('{{ $s->id }}')" aria-label="Editar secciÃ³n {{ $s->nombre }} {{ $s->codigo }}" title="Editar secciÃ³n">
<strong>{{ $s->codigo }}</strong><span>{{ $s->poblacion }} est.</span>@php($labs = $actividadesSede->where('seccion',$s->id)->whereIn('tipo',['L','LAB','LABORATORIO'])->count())@if($labs)<small>{{ $labs }} LAB</small>@endif
<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 5 4 4M4 20l4-1L20 7l-4-4L4 15z"/></svg></button>
@endforeach</div></td></tr>
@endforeach
</tbody></table></div>
<p class="gh-ui-muted">Seleccione una secciÃ³n para editar sus datos.</p>
</section>
@else
<section class="quality-panel" wire:key="asignacion-unificada-{{ $periodo }}-{{ $plan }}-{{ $sede }}" x-data="{ cicloLocal:'', buscarLocal:'', cursoActivo:'', seccionActiva:'', docenteLocal:'', ocupado:false, confirmarIds:[], confirmarDocente:'', confirmarTexto:'', coincide(el){return (!this.cicloLocal || this.cicloLocal===el.dataset.ciclo) && el.dataset.curso.toLowerCase().includes(this.buscarLocal.toLowerCase());}, async aplicar(grupo, docente){if(this.ocupado || !grupo.length || docente==='')return; this.ocupado=true; try{return await $wire.asignarDirecto(grupo,docente==='retirar'?'':docente);}finally{this.ocupado=false;}} }">
<h2>AsignaciÃ³n docente</h2>
<div class="gh-section-actions"><label>Ciclo<select x-model="cicloLocal" x-on:change="cursoActivo='';seccionActiva=''"><option value="">Todos los ciclos</option>@foreach($seccionesSede->pluck('ciclo')->unique()->sort() as $c)<option value="{{ $c }}">Ciclo {{ $c }}</option>@endforeach</select></label><label>Buscar curso<input type="search" x-model="buscarLocal" x-on:input="cursoActivo='';seccionActiva=''" placeholder="Nombre del curso"></label></div>
@if($actividadesSede->isEmpty())<p class="gh-plan-empty">No hay actividades generadas.</p>@else
@php($gruposAsignacion=$seccionesSede->sortBy('nombre')->sortBy('ciclo')->groupBy(fn($s)=>$s->id_curso_plan.'-'.$s->tipo))
<div x-cloak x-show="confirmarIds.length" class="gh-plan-empty" role="region" aria-label="Confirmar asignaciÃ³n"><p x-text="confirmarTexto"></p><div class="gh-section-actions"><button type="button" x-on:click="confirmarIds=[]">Cancelar</button><button type="button" class="institutional-primary" x-bind:disabled="ocupado" x-on:click="if(await aplicar(confirmarIds,confirmarDocente)===true) confirmarIds=[]">Confirmar</button></div></div><div class="gh-asig-layout"><nav class="gh-asig-cursos" aria-label="Cursos">
@foreach($gruposAsignacion as $clave=>$grupo)
@php($curso=$grupo->first())
<button type="button" data-ciclo="{{ $curso->ciclo }}" data-curso="{{ $curso->nombre }}" x-show="coincide($el)" x-bind:aria-pressed="cursoActivo===@js((string)$clave)" x-on:click="cursoActivo=@js((string)$clave); seccionActiva=@js((string)$grupo->sortBy('codigo')->first()->id); docenteLocal=''" class="gh-asig-curso"><strong>{{ $curso->nombre }}</strong><small>Ciclo {{ $curso->ciclo }} Â· {{ $grupo->count() }} {{ $grupo->count()===1?'secciÃ³n':'secciones' }} @if($curso->tipo==='REPETICION') Â· RepeticiÃ³n @endif</small></button>
@endforeach
</nav><div class="gh-asig-detalle">
<p x-show="!cursoActivo" class="gh-plan-empty">Seleccione un curso para consultar y asignar sus docentes.</p>
@foreach($gruposAsignacion as $clave=>$grupo)
@php($curso=$grupo->first())
@php($idsCurso=$actividadesSede->whereIn('seccion',$grupo->pluck('id'))->pluck('id')->map(fn($id)=>(string)$id)->values()->all())
<div x-cloak x-show="cursoActivo===@js((string)$clave)" wire:key="asignar-curso-{{ $clave }}">
<h3>{{ $curso->nombre }}</h3>
<div class="gh-section-actions"><label>Docente<select x-model="docenteLocal"><option value="">Seleccione docente</option><option value="retirar">Retirar asignaciÃ³n</option>@foreach($docentes as $d)<option value="{{ $d->id_docente }}">{{ $d->nombres }} {{ $d->apellido_paterno }}</option>@endforeach</select></label><button type="button" class="institutional-primary" x-bind:disabled="ocupado || !docenteLocal" x-on:click="confirmarIds=@js($idsCurso); confirmarDocente=docenteLocal; confirmarTexto='Â¿Aplicar a todas las secciones del curso?'">Asignar curso completo</button></div>
<div class="gh-asig-tabs">@foreach($grupo->sortBy('codigo') as $s)<button type="button" x-bind:aria-pressed="seccionActiva===@js((string)$s->id)" x-on:click="seccionActiva=@js((string)$s->id)">SecciÃ³n {{ $s->codigo }}</button>@endforeach</div>
@foreach($grupo->sortBy('codigo') as $s)
@php($actsSeccion=$actividadesSede->where('seccion',$s->id)->sortBy(fn($a)=>(['T'=>0,'P'=>1,'LAB'=>2,'L'=>2][$a->tipo]??3).'-'.$a->grupo))
@php($idsSeccion=$actsSeccion->pluck('id')->map(fn($id)=>(string)$id)->values()->all())
<div x-cloak x-show="seccionActiva===@js((string)$s->id)" wire:key="asig-seccion-{{ $s->id }}"><div class="gh-section-actions"><span>{{ $s->poblacion }} estudiantes</span><button type="button" x-bind:disabled="ocupado || !docenteLocal" x-on:click="confirmarIds=@js($idsSeccion); confirmarDocente=docenteLocal; confirmarTexto='Â¿Aplicar a todas las actividades de esta secciÃ³n?'">Asignar secciÃ³n</button></div>
@foreach($actsSeccion as $a)<div class="gh-asig-actividad" wire:key="asig-act-{{ $a->id }}"><div><strong>{{ ['T'=>'TeorÃ­a','P'=>'PrÃ¡ctica','LAB'=>'Laboratorio','L'=>'Laboratorio'][$a->tipo]??$a->tipo }} @if($a->grupo!=='GENERAL') Â· {{ $a->grupo }} @endif</strong><small>{{ $a->poblacion }} estudiantes Â· {{ $a->horas }} h</small></div><select aria-label="Docente de {{ $a->tipo }} {{ $a->grupo }}" x-bind:disabled="ocupado" x-on:change="const el=$event.target; try{if(await aplicar([@js((string)$a->id)],el.value)!==true) el.value=@js($a->docente?(string)$a->docente:'retirar');}catch(e){el.value=@js($a->docente?(string)$a->docente:'retirar');}"><option value="retirar" @selected(!$a->docente)>Sin asignar</option>@foreach($docentes as $d)<option value="{{ $d->id_docente }}" @selected((string)$a->docente===(string)$d->id_docente)>{{ $d->nombres }} {{ $d->apellido_paterno }}</option>@endforeach</select></div>@endforeach

</div>@endforeach
</div>@endforeach
</div></div>

@endif
</section>
@endif

@elseif($etapa==='disponibilidad')


@livewire(\App\Modules\GestionHorarios\Livewire\DocentesPorSede::class,['periodo'=>(int)$periodo,'integrado'=>true],key('recursos-'.$periodo))


@elseif($etapa==='restricciones')
<section class="quality-panel"><h2>Restricciones del periodo</h2><p>Bloqueos semanales obligatorios. Los bloqueos de todo el periodo y ciclo afectan a ambas sedes.</p><h3>Nuevo bloqueo</h3><div class="gh-plan-form">
<label>Motivo<input wire:model="motivoBloqueo"></label>
<label>Alcance<select wire:model.live="alcanceBloqueo"><option value="GLOBAL">Todo el periodo</option><option value="CICLO">Ciclo</option><option value="DOCENTE">Docente</option><option value="AMBIENTE">Ambiente</option></select></label>
@if($alcanceBloqueo!=='GLOBAL')
<label>Aplicar a<select wire:model="objetivoBloqueo"><option value="">Seleccione una opciÃ³n</option>
@if($alcanceBloqueo==='CICLO')
@foreach(range(1,10) as $c)
<option value="{{ $c }}">Ciclo {{ $c }}</option>
@endforeach
@elseif($alcanceBloqueo==='DOCENTE')
@foreach($docentes as $d)
<option value="{{ $d->id_docente }}">{{ $d->nombres }} {{ $d->apellido_paterno }}</option>
@endforeach
@else
@foreach($ambientesLista as $a)
<option value="{{ $a->id_ambiente }}">{{ $a->codigo }} Â· {{ $a->nombre }}</option>
@endforeach
@endif
</select></label>
@endif
<label>DÃ­a<select wire:model="diaBloqueo">
@foreach(\App\Modules\GestionHorarios\Services\PlanificacionSedes::DIAS as $d)
<option>{{ $d }}</option>
@endforeach
</select></label>
<label>Hora de inicio<select wire:model="inicioBloqueo">@foreach(range(7,19) as $h)<option value="{{ $h }}">{{ sprintf('%02d:00',$h) }}</option>@endforeach</select></label>
<label>Hora de fin<select wire:model="finBloqueo">@foreach(range(8,20) as $h)<option value="{{ $h }}">{{ sprintf('%02d:00',$h) }}</option>@endforeach</select></label>
<button type="button" class="institutional-primary" wire:click="guardarBloqueo" wire:loading.attr="disabled">Registrar bloqueo</button></div>
<h3>Bloqueos registrados</h3>
@if($restricciones->isEmpty())<p class="gh-plan-empty">No hay bloqueos adicionales registrados.</p>@else
<div class="quality-table-wrap"><table class="quality-table"><thead><tr><th>Motivo</th><th>Alcance</th><th>DÃ­a</th><th>Horario</th><th>Estado</th><th>AcciÃ³n</th></tr></thead><tbody>
@foreach($restricciones as $b)
@php($param=json_decode($b->parametros,true))
<tr><td>{{ $b->nombre }}</td><td>{{ ['GLOBAL'=>'Todo el periodo','CICLO'=>'Ciclo','DOCENTE'=>'Docente','AMBIENTE'=>'Ambiente'][$param['alcance']]??$param['alcance'] }} @if($param['alcance']==='CICLO'){{ $param['objetivo'] }}@elseif($param['alcance']==='DOCENTE'){{ $docentes->get($param['objetivo'])->nombres??'' }} {{ $docentes->get($param['objetivo'])->apellido_paterno??'' }}@elseif($param['alcance']==='AMBIENTE'){{ $ambientesLista->firstWhere('id_ambiente',$param['objetivo'])->nombre??'Ambiente no disponible' }}@endif</td><td>{{ $param['dia'] }}</td><td>{{ sprintf('%02d:00',$param['inicio']) }}â€“{{ sprintf('%02d:00',$param['fin']) }}</td><td>{{ $b->activa?'Activa':'Inactiva' }}</td><td><button type="button" wire:click="alternarBloqueo({{ $b->id_restriccion }},'{{ \App\Modules\GestionHorarios\Services\BloqueosAcademicos::huella($b) }}')" wire:confirm="Â¿Cambiar el estado de esta restricciÃ³n?">{{ $b->activa?'Desactivar':'Activar' }}</button></td></tr>
@endforeach</tbody></table></div>@endif
</section>
@elseif($etapa==='horarios')

<section class="quality-panel">
<h2>GeneraciÃ³n de horarios</h2><p>La generaciÃ³n automÃ¡tica considera Trujillo y Valle Jequetepeque conjuntamente.</p><div class="gh-ui-metrics">@foreach($preparacion as $nombre=>$valor)<div class="gh-ui-metric"><small>{{ $nombre }}</small><strong>{{ $valor }}</strong></div>@endforeach</div><p class="gh-ui-muted">Los indicadores son informativos. El motor comprueba la factibilidad y las restricciones antes de generar.</p>

<div class="gh-plan-form">
<label>Tiempo de bÃºsqueda (segundos)<input type="number" min="1" max="150" wire:model="segundos">
</label>
<button type="button" class="institutional-secondary" wire:click="comprobarPreparacion" wire:loading.attr="disabled">Comprobar preparaciÃ³n</button>
<button type="button" class="institutional-primary" wire:click="generar" wire:loading.attr="disabled">Generar horario conjunto</button>
<button type="button" class="institutional-secondary" wire:click="crearBorrador">Crear horario manual</button>
</div>

<p wire:loading wire:target="generar" role="status">Generando horario conjuntoâ€¦</p><h3>Propuestas del periodo</h3>@if($propuestas->isEmpty())<p class="gh-plan-empty" role="status">AÃºn no hay propuestas de horarios en este periodo.</p>@endif
@foreach($propuestas as $p)
<button type="button" class="institutional-secondary" wire:click="abrir('{{ $p->id }}')">VersiÃ³n {{ $p->version }} Â· revisiÃ³n {{ $p->revision }} Â· {{ $p->estado }}</button>
@endforeach


@foreach($diagnosticos as $diagnostico)
<p role="alert" class="quality-alert">{{ $diagnostico }}</p>
@endforeach
@if($detalle)


@php($e=$detalle['entrada'])

@php($r=$detalle['resultado'])

@php($secs=array_column($e['secciones'],null,'id'))

@php($acts=array_column($e['actividades'],null,'id'))
@php($editable=!in_array($detalle['registro']->estado,['APROBADO','PUBLICADO','ARCHIVADO']))

<h3>Editor semanal Â· {{ $detalle['registro']->estado }} Â· revisiÃ³n {{ $revision }}</h3>
<div class="gh-ui-actions">
<button type="button" wire:click="duplicar">Duplicar propuesta</button>
<button type="button" wire:click="validar">Validar propuesta</button>
@if(auth()->user()->hasRole('director_escuela'))
@if(in_array($detalle['registro']->estado,['BORRADOR','GENERADO','VALIDADO','EN_REVISION']))
<button type="button" wire:click="decidir('aprobar')">Aprobar horario</button>
@endif
@if($detalle['registro']->estado==='APROBADO')
<button type="button" wire:click="decidir('publicar')" wire:confirm="Â¿Publicar esta versiÃ³n? Se conservarÃ¡ el horario anterior en el historial.">Publicar horario</button>
@endif
@if($detalle['registro']->estado!=='ARCHIVADO')
<button type="button" wire:click="decidir('archivar')" wire:confirm="Â¿Archivar esta versiÃ³n?">Archivar horario</button>
@endif
@endif
<a href="{{ route('gestion-horarios.exportar-propuesta',['id'=>$propuesta,'formato'=>'pdf','sede'=>$sede]) }}">Exportar PDF</a>
<a href="{{ route('gestion-horarios.exportar-propuesta',['id'=>$propuesta,'formato'=>'xlsx','sede'=>$sede]) }}">Exportar Excel</a>
</div>
<label>Ciclo<select wire:model.live="ciclo">
<option value="">Todos</option>
@foreach(array_unique(array_map(fn($s)=>($s['repeticion']??false)?($s['ciclo_asistente']??$s['ciclo']):$s['ciclo'],$e['secciones'])) as $c)
<option value="{{ $c }}">{{ $c }}</option>
@endforeach
</select>
</label>
<label>SecciÃ³n<select wire:model.live="seccion">
<option value="">Todas</option>
@foreach($e['secciones'] as $s)

@if($s['sede_id']===$sede)
<option value="{{ $s['id'] }}">{{ $s['nombre'] }} Â· {{ $s['etiqueta'] }}</option>
@endif

@endforeach
</select>
</label>
<div class="quality-table-wrap">
<table class="quality-table">
<thead>
<tr>
<th>Hora</th>
@foreach($e['configuracion']['calendario']['dias'] as $d)
<th>{{ $d }}</th>
@endforeach
</tr>
</thead>
<tbody>
@foreach($bloques as $b)
<tr>
<th>{{ $b->hora_inicio }}â€“{{ $b->hora_fin }}</th>
@foreach($e['configuracion']['calendario']['dias'] as $d)
<td>
@foreach($r['sesiones']??[] as $s)

@php($a=$acts[$s['actividad_id']]??null)

@if($a && $a['sede_id']===$sede && ($ciclo===''||(string)($a['repeticion']?$a['ciclo_asistente']:$secs[$a['seccion_id']]['ciclo'])===$ciclo) && ($seccion===''||in_array($seccion,$a['secciones_participantes']??[$a['seccion_id']],true)) && $s['dia']===$d && $s['inicio']<\App\Modules\GestionHorarios\Services\PlanificacionSedes::horaMotor($b->hora_fin) && \App\Modules\GestionHorarios\Services\PlanificacionSedes::horaMotor($b->hora_inicio)<$s['fin'])
<button type="button" wire:click="seleccionarSesion('{{ $s['sesion_motor'] }}')">{{ $secs[$a['seccion_id']]['nombre'] }} Â· {{ $secs[$a['seccion_id']]['etiqueta'] }} Â· {{ $a['tipo'] }} {{ ($s['fijada']??false)?'Â· Fijada':'' }}</button>
@endif

@endforeach
</td>
@endforeach
</tr>
@endforeach
</tbody>
</table>
</div>
<fieldset @disabled(!$editable)>
<legend>Colocar o mover sesiÃ³n</legend>
<label>Actividad y sesiÃ³n<select aria-label="Actividad y sesiÃ³n" wire:model="sesion">
<option value="">Seleccione actividad</option>
@foreach($e['actividades'] as $a)

@if($a['sede_id']===$sede)

@foreach($a['duraciones'] as $n=>$dur)
<option value="{{ $a['id'] }}:{{ $n+1 }}">{{ $secs[$a['seccion_id']]['nombre'] }} Â· {{ $secs[$a['seccion_id']]['etiqueta'] }} Â· {{ $a['tipo'] }} Â· sesiÃ³n {{ $n+1 }} Â· {{ $dur }} h {{ collect($r['sesiones']??[])->contains('sesion_motor',$a['id'].':'.($n+1))?'Programada':'Pendiente' }}</option>
@endforeach

@endif

@endforeach
</select>
</label>
<label>DÃ­a<select aria-label="DÃ­a" wire:model="dia">
@foreach($e['configuracion']['calendario']['dias'] as $d)
<option value="{{ $d }}">{{ $d }}</option>
@endforeach
</select>
</label>
<label>Hora de inicio<select aria-label="Hora de inicio" wire:model="inicio">
<option value="">Seleccione hora</option>
@foreach($bloques as $b)
<option value="{{ substr($b->hora_inicio,0,5) }}">{{ substr($b->hora_inicio,0,5) }}</option>
@endforeach
</select>
</label>
<label>Ambiente<select aria-label="Ambiente" wire:model="ambiente">
<option value="">Seleccione ambiente</option>
@foreach($e['ambientes'] as $a)

@if($a['sede_id']===$sede && $a['activo'])
<option value="{{ $a['id'] }}">{{ $a['codigo'] }} Â· {{ $a['nombre'] }} Â· {{ $a['capacidad'] }} plazas</option>
@endif

@endforeach
</select>
</label>
<button type="button" class="institutional-primary" wire:click="colocar">Guardar sesiÃ³n</button>
</fieldset>
<fieldset @disabled(!$editable)><legend>Docente y distribuciÃ³n de horas de la actividad seleccionada</legend>
<label>Docente de la actividad<select wire:model="docenteSesion"><option value="">Seleccione docente</option>
@foreach($docentes as $d)
<option value="{{ $d->id_docente }}">{{ $d->nombres }} {{ $d->apellido_paterno }}</option>
@endforeach
</select></label>
<label>Duraciones de sesiones, separadas por comas<input wire:model="patron" placeholder="2, 2"></label>
<button type="button" wire:click="actualizarActividad" wire:confirm="Â¿Actualizar esta actividad del periodo? Se retirarÃ¡n sus sesiones del borrador para volver a colocarlas. Las propuestas anteriores requerirÃ¡n nueva validaciÃ³n.">Actualizar actividad</button>
</fieldset>
<fieldset @disabled(!$editable)><legend>Copiar una distribuciÃ³n compatible</legend>
@foreach(['distribucionOrigen'=>'SecciÃ³n de origen','distribucionDestino'=>'SecciÃ³n de destino'] as $campo=>$nombre)
<label>{{ $nombre }}<select wire:model="{{ $campo }}"><option value="">Seleccione secciÃ³n</option>
@foreach($e['secciones'] as $s)
<option value="{{ $s['id'] }}">{{ $s['sede_id'] }} Â· {{ $s['nombre'] }} Â· {{ $s['etiqueta'] }}</option>
@endforeach
</select></label>
@endforeach
<label>Ambiente para la distribuciÃ³n de destino<select wire:model="ambienteDistribucion"><option value="">Conservar ambientes del destino</option>
@foreach($e['ambientes'] as $a)
<option value="{{ $a['id'] }}">{{ $a['sede_id'] }} Â· {{ $a['codigo'] }} Â· {{ $a['nombre'] }}</option>
@endforeach
</select></label>
<button type="button" wire:click="copiarDistribucion">Copiar distribuciÃ³n</button>
</fieldset>
<table class="quality-table">
<thead>
<tr>
<th>SesiÃ³n</th>
<th>DÃ­a y hora</th>
<th>Operaciones</th>
</tr>
</thead>
<tbody>
@foreach($r['sesiones']??[] as $s)
<tr>
<td>{{ $secs[$acts[$s['actividad_id']]['seccion_id']]['nombre'] }} Â· {{ $acts[$s['actividad_id']]['tipo'] }}</td>
<td>{{ $s['dia'] }} {{ $s['inicio'] }}:00â€“{{ $s['fin'] }}:00</td>
<td>
<button type="button" wire:click="seleccionarSesion('{{ $s['sesion_motor'] }}')">Mover sesiÃ³n</button>
@if($editable)
<button type="button" wire:click="fijar('{{ $s['sesion_motor'] }}',{{ ($s['fijada']??false)?'false':'true' }})">{{ ($s['fijada']??false)?'Quitar fijaciÃ³n':'Fijar sesiÃ³n' }}</button>
<button type="button" wire:click="eliminarSesion('{{ $s['sesion_motor'] }}')" wire:confirm="Â¿Eliminar esta sesiÃ³n del borrador?">Eliminar sesiÃ³n</button>
@endif
</td>
</tr>
@endforeach
</tbody>
</table>

@endif

</section>

@endif


@else
<p class="gh-plan-empty" role="status">Seleccione el plan y el periodo acadÃ©mico.</p>
@endif

</div>
