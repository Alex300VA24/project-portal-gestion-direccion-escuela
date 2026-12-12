<?php

namespace App\Modules\GestionHorarios\Livewire;

use App\Modules\GestionHorarios\Services\BloqueosAcademicos;
use App\Modules\GestionHorarios\Services\ContextoAcademicoHorarios;
use App\Modules\GestionHorarios\Services\MotorSedes;
use App\Modules\GestionHorarios\Services\PlanificacionSedes;
use App\Modules\GestionHorarios\Services\PrepararOfertaSedes;
use App\Modules\GestionHorarios\Services\PropuestasHorarios;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

final class GestionAcademica extends Component
{
    #[Url]
    public string $periodo = '';

    #[Url]
    public string $plan = '';

    #[Url]
    public string $sede = 'TRUJILLO';

    #[Url]
    public string $etapa = 'vacantes';

    public array $filas = [];

    public string $filtroCiclo = "";

    public string $buscarCurso = "";

    public array $seleccionActividades = [];

    public array $seleccionSecciones = [];

    public string $docenteAsignar = '';

    public string $seccionOrigen = '';

    #[Url]
    public string $propuesta = '';

    public string $mensaje = '';

    public array $resultado = [];

    public int $segundos = 30;

    public string $ciclo = '';

    public string $seccion = '';

    public string $sesion = '';

    public string $dia = 'LUNES';

    public string $inicio = '';

    public string $ambiente = '';

    public string $docenteSesion = '';

    public string $patron = '';

    public string $seccionEditar = '';

    public string $codigoEditar = '';

    public int $poblacionEditar = 1;

    public int $capacidadEditar = 1;


    public string $ofertaTipo = 'REGULAR';

    public string $distribucionOrigen = '';

    public string $distribucionDestino = '';

    public string $ambienteDistribucion = '';

    public string $periodoOrigen = '';

    public bool $generacionParcial = false;

    public string $alcanceBloqueo = 'GLOBAL';

    public string $objetivoBloqueo = '';

    public string $motivoBloqueo = '';

    public string $diaBloqueo = 'LUNES';

    public int $inicioBloqueo = 7;

    public int $finBloqueo = 8;

    #[Locked]
    public int $revision = 0;

    protected function messages(): array
    {
        return ['required' => 'Complete :attribute.', 'integer' => ':attribute debe ser un entero.', 'in' => 'Seleccione una opcion valida para :attribute.', 'min' => ':attribute no alcanza el valor minimo permitido.', 'regex' => 'Revise el formato de :attribute.'];
    }

    public function boot(): void
    {
        PlanificacionSedes::administrar(auth()->user());
    }

    public function mount(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('gestion_horarios.vacante_sede')) {
            return;
        }
        $this->periodo = (string) request()->query('periodo', session('gestion_horarios.periodo_seleccionado', ''));
        $this->plan = (string) request()->query('plan', session('gestion_horarios.workspace.plan', ''));
        $this->sede = (string) request()->query('sede', 'TRUJILLO');
        if (! isset(PlanificacionSedes::SEDES[$this->sede])) {
            $this->sede = 'TRUJILLO';
        }
        $defecto = match (request()->route()?->getName()) {
            'gestion-horarios.secciones' => 'secciones','gestion-horarios.asignacion-docente' => 'asignacion',
            'gestion-horarios.disponibilidad-docente','gestion-horarios.ambientes' => 'disponibilidad',
            'gestion-horarios.horarios','gestion-horarios.preparacion' => 'horarios','gestion-horarios.restricciones' => 'restricciones',default => 'vacantes'
        };
        $this->etapa = (string) request()->query('etapa', $defecto);
        if (! in_array($this->etapa, ['vacantes', 'secciones', 'asignacion', 'disponibilidad', 'horarios', 'restricciones'], true)) {
            $this->etapa = 'vacantes';
        }
        if ($this->plan === '' && ContextoAcademicoHorarios::planes()->count() === 1) {
            $this->plan = (string) ContextoAcademicoHorarios::planes()->value('id_plan');
        }
        $this->cargarVacantes();
        if (request()->filled('propuesta')) {
            $this->abrir((string) request('propuesta'));
        }
    }

    private function contexto(): int
    {
        $this->validate(['periodo' => 'required|integer|min:1', 'plan' => 'required|integer|min:1', 'sede' => 'in:TRUJILLO,VALLE_JEQUETEPEQUE']);
        abort_unless(ContextoAcademicoHorarios::planes()->where('id_plan', (int) $this->plan)->exists(), 404);
        abort_unless(DB::table('core.periodo_academico')->where('id_periodo', (int) $this->periodo)->exists(), 404);
        session(['gestion_horarios.periodo_seleccionado' => $this->periodo, 'gestion_horarios.workspace.plan' => $this->plan]);

        return (int) $this->periodo;
    }

    public function updatedPeriodo(): void
    {
        $this->reiniciar();
    }

    public function updatedPlan(): void
    {
        $this->reiniciar();
    }

    public function updatedSede(): void
    {
        $this->filtroCiclo = "";
        $this->buscarCurso = "";
        $this->seleccionSecciones = [];
        $this->seleccionActividades = [];
        $this->cargarVacantes();
    }

    public function updatedOfertaTipo(): void
    {
        $this->filtroCiclo = "";
        $this->buscarCurso = "";
        $this->cargarVacantes();
    }

    public function updatedAlcanceBloqueo(): void
    {
        $this->objetivoBloqueo = '';
    }

    private function reiniciar(): void
    {
        $this->reset('propuesta', 'revision', 'filtroCiclo', 'buscarCurso', 'seleccionActividades', 'seleccionSecciones', 'resultado', 'mensaje');
        $this->cargarVacantes();
    }

    public function cargarVacantes(): void
    {
        $this->filas = [];
        if (! ctype_digit($this->periodo) || ! ctype_digit($this->plan) || ! DB::connection()->getSchemaBuilder()->hasTable('gestion_horarios.vacante_sede')) {
            return;
        }
        if (! ContextoAcademicoHorarios::planes()->where('id_plan', (int) $this->plan)->exists()) {
            return;
        }
        $cursos = DB::table('core.curso_plan as cp')->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')->where('cp.id_plan', (int) $this->plan)->pluck('c.horas_laboratorio', 'cp.id_curso_plan');
        $guardadas = DB::table('gestion_horarios.vacante_sede')->where('id_periodo', (int) $this->periodo)->where('tipo', $this->ofertaTipo)->where('sede', $this->sede)->whereIn('id_curso_plan', $cursos->keys())->get()->keyBy('id_curso_plan');
        foreach ($cursos as $id => $horasLab) {
            $v = $guardadas->get($id);
            $this->filas[$id] = [
                'demanda' => $v?->demanda ?? '',
                'tipo' => $this->ofertaTipo, 'ciclo_asistente' => $v?->ciclo_asistente ?? '',
                'version' => $v?->version,
            ];
        }
    }

    public function guardarBorradorDemanda(array $cambios): bool
    {
        abort_unless($this->etapa === 'vacantes', 422);
        if ($cambios === []) {
            return true;
        }
        $periodo = $this->contexto();
        $permitidos = DB::table('core.curso_plan')->where('id_plan', (int) $this->plan)->pluck('id_curso_plan')->map(fn ($id) => (int) $id)->all();
        $lote = [];
        foreach ($cambios as $clave => $valor) {
            abort_unless(preg_match('/^(\d+)\.(demanda|ciclo_asistente)$/', (string) $clave, $partes) && is_string($valor), 422);
            $id = (int) $partes[1];
            abort_unless(in_array($id, $permitidos, true) && isset($this->filas[$id]), 404);
            abort_unless($partes[2] === 'demanda' || $this->ofertaTipo === 'REPETICION', 422);
            $lote[$id] ??= $this->filas[$id];
            $lote[$id][$partes[2]] = $valor;
            $lote[$id]['tipo'] = $this->ofertaTipo;
        }
        foreach ($lote as $id => $fila) {
            if (($fila['demanda'] ?? '') === '' && ! isset($fila['version']) && ($fila['ciclo_asistente'] ?? '') === '') {
                unset($lote[$id]);
                continue;
            }
            if (($fila['demanda'] ?? '') === '') {
                PlanificacionSedes::rechazar('Ingrese una demanda o 0 para retirarla.');
            }
        }
        if ($lote !== []) {
            (new PrepararOfertaSedes(DB::connection()))->guardar(auth()->user(), $periodo, $this->sede, $lote);
            $this->cargarVacantes();
        }
        $this->mensaje = 'Demanda guardada.';
        return true;
    }

    public function importar(): void
    {
        PlanificacionSedes::rechazar('Prematrícula aún no identifica la sede. Registre la demanda por sede.');
    }

    public function dimensionar(): void
    {
        $p = $this->contexto();
        $cursos = DB::table('gestion_horarios.vacante_sede')->where('id_periodo', $p)->where('sede', $this->sede)->where('tipo', $this->ofertaTipo)->whereIn('id_curso_plan', DB::table('core.curso_plan')->where('id_plan', (int) $this->plan)->select('id_curso_plan'))->pluck('id_curso_plan')->all();
        if (! $cursos) {
            PlanificacionSedes::rechazar('Registre la demanda antes de generar secciones.');
        }
        (new PrepararOfertaSedes(DB::connection()))->dimensionar(auth()->user(), $p, $this->sede, $cursos, $this->ofertaTipo);
        $this->etapa = 'secciones';
        $this->mensaje = 'Secciones y actividades guardadas. Revise las asignaciones docentes.';
    }

    public function asignarDirecto(array $ids, string $docente): bool
    {
        $periodo = $this->contexto();
        abort_unless($ids && DB::table('gestion_horarios.actividad_planificada as a')
            ->join('gestion_horarios.seccion_planificada as s','s.id','=','a.seccion')
            ->join('core.curso_plan as cp','cp.id_curso_plan','=','s.id_curso_plan')
            ->where('s.id_periodo',$periodo)->where('s.sede',$this->sede)->where('cp.id_plan',(int)$this->plan)
            ->where('s.activa',true)->whereIn('a.id',$ids)->count() === count(array_unique($ids)), 422);
        $this->docenteAsignar = $docente;
        $seleccion = $this->seleccionActividades;
        $secciones = $this->seleccionSecciones;
        try { $this->asignarActividades($ids); } finally {
            $this->seleccionActividades = $seleccion;
            $this->seleccionSecciones = $secciones;
        }
        return true;
    }

    public function asignarActividades(array $ids): void
    {
        $this->seleccionActividades = $ids;
        $this->seleccionSecciones = [];
        $this->asignar();
    }

    public function asignar(): void
    {
        $p = $this->contexto();
        $this->validate(['docenteAsignar' => 'nullable|integer|min:1']);
        $ids = $this->seleccionActividades;
        if ($this->seleccionSecciones) {
            $ids = array_unique(array_merge($ids, DB::table('gestion_horarios.actividad_planificada')->whereIn('seccion', $this->seleccionSecciones)->pluck('id')->all()));
        }
        (new PrepararOfertaSedes(DB::connection()))->asignar(auth()->user(), $p, $ids, $this->docenteAsignar === '' ? null : (int) $this->docenteAsignar);
        $this->mensaje = 'Asignaciones guardadas.';
    }

    public function copiarAsignaciones(): void
    {
        $this->contexto();
        (new PrepararOfertaSedes(DB::connection()))->copiarAsignaciones(auth()->user(), $this->seccionOrigen, $this->seleccionSecciones);
        $this->mensaje = 'Asignaciones copiadas a las secciones seleccionadas.';
    }

    public function copiarPeriodo(): void
    {
        $this->validate(['periodoOrigen' => 'required|integer|min:1']);
        (new PrepararOfertaSedes(DB::connection()))->copiarPeriodo(auth()->user(), (int) $this->periodoOrigen, $this->contexto(), $this->sede);
        $this->mensaje = 'Asignaciones compatibles del periodo anterior copiadas.';
    }

    public function compartir(bool $unir): void
    {
        (new PrepararOfertaSedes(DB::connection()))->compartir(auth()->user(), $this->contexto(), $this->seleccionActividades, $unir);
        $this->mensaje = $unir ? 'Actividades compartidas guardadas.' : 'Actividades separadas.';
    }

    public function actualizarActividad(): void
    {
        [$actividad] = self::descomponerSesion($this->sesion);
        $this->validate(['docenteSesion' => 'required|integer|min:1', 'patron' => 'required|regex:/^\d+(\s*,\s*\d+)*$/']);
        (new PropuestasHorarios(DB::connection()))->actualizarActividad(auth()->user(), $this->propuesta, $this->revision, $actividad, (int) $this->docenteSesion, array_map('intval', explode(',', $this->patron)));
        $this->abrir($this->propuesta);
        $this->mensaje = 'Actividad actualizada en el periodo. Coloque sus sesiones y valide nuevamente.';
    }

    public function copiarDistribucion(): void
    {
        (new PropuestasHorarios(DB::connection()))->copiarDistribucion(auth()->user(), $this->propuesta, $this->revision, $this->distribucionOrigen, $this->distribucionDestino, $this->ambienteDistribucion ?: null);
        $this->abrir($this->propuesta);
        $this->mensaje = 'Distribución compatible copiada.';
    }

    public function guardarBloqueo(): void
    {
        $p = BloqueosAcademicos::parametros($this->alcanceBloqueo, $this->objetivoBloqueo, $this->diaBloqueo, $this->inicioBloqueo, $this->finBloqueo);
        (new BloqueosAcademicos)->guardar(auth()->user(), $this->contexto(), $p, $this->motivoBloqueo);
        $this->mensaje = 'Restricción guardada. Valide nuevamente las propuestas.';
    }

    public function alternarBloqueo(int $id, string $huella): void
    {
        (new BloqueosAcademicos)->alternar(auth()->user(), $this->contexto(), $id, $huella);
        $this->mensaje = 'Estado de la restricción actualizado.';
    }

    public function editarSeccion(string $id): void
    {
        $p = $this->contexto();
        $s = DB::table('gestion_horarios.seccion_planificada')->where('id', $id)->where('id_periodo', $p)->first();
        abort_unless($s, 404);
        $this->seccionEditar = $id;
        $this->codigoEditar = $s->codigo;
        $this->poblacionEditar = $s->poblacion;
        $this->capacidadEditar = $s->capacidad;
    }

    public function guardarSeccion(): void
    {
        $this->contexto();
        (new PrepararOfertaSedes(DB::connection()))->editarSeccion(auth()->user(), $this->seccionEditar, $this->codigoEditar, $this->poblacionEditar, $this->capacidadEditar);
        $this->seccionEditar = '';
        $this->mensaje = 'Sección actualizada.';
    }

    public function crearBorrador(): void
    {
        $id = (new PropuestasHorarios(DB::connection()))->crear(auth()->user(), $this->contexto());
        $this->abrir($id);
    }

    public function comprobarPreparacion(): void
    {
        $this->resultado = (new MotorSedes(DB::connection()))->generar(auth()->user(), $this->contexto(), $this->segundos, true);
        $this->mensaje = ($this->resultado['bloqueadas'] ?? 1) > 0 ? 'Hay impedimentos para generar. Revise los diagnósticos.' : 'Comprobación de preparación completada.';
    }

    public function generar(): void
    {
        if ($this->generacionParcial && ! $this->seleccionActividades) {
            PlanificacionSedes::rechazar('Seleccione las actividades que desea regenerar en Asignación docente.');
        }
        $this->resultado = (new MotorSedes(DB::connection()))->generar(auth()->user(), $this->contexto(), $this->segundos, false, $this->propuesta ?: null, $this->generacionParcial ? $this->seleccionActividades : []);
        if (isset($this->resultado['propuesta_id'])) {
            $this->abrir($this->resultado['propuesta_id']);
        }
    }

    public function abrir(string $id): void
    {
        $p = (new PropuestasHorarios(DB::connection()))->leer($id);
        $this->periodo = (string) $p['registro']->id_periodo;
        $this->propuesta = $id;
        $this->revision = (int) $p['registro']->revision;
        $this->etapa = 'horarios';
    }

    public function duplicar(): void
    {
        $this->abrir((new PropuestasHorarios(DB::connection()))->duplicar(auth()->user(), $this->propuesta));
    }

    public function colocar(): void
    {
        $this->contexto();
        $p = (new PropuestasHorarios(DB::connection()))->leer($this->propuesta);
        $e = (new MotorSedes(DB::connection()))->entrada((int) $this->periodo);
        [$aid,$n] = self::descomponerSesion($this->sesion);
        $a = collect($e['actividades'])->firstWhere('id', $aid);
        if (! $a || ! isset($a['duraciones'][$n - 1])) {
            PlanificacionSedes::rechazar('Seleccione una sesión pendiente válida.');
        }
        $inicio = PlanificacionSedes::horaMotor($this->inicio);
        $franja = ['actividad_id' => $aid, 'dia' => $this->dia, 'inicio' => $inicio, 'fin' => $inicio + $a['duraciones'][$n - 1], 'ambiente_id' => $this->ambiente ?: null, 'fijada' => false];
        (new PropuestasHorarios(DB::connection()))->editar(auth()->user(), $this->propuesta, $this->revision, $this->sesion, $franja);
        $this->abrir($this->propuesta);
        $this->mensaje = 'Borrador guardado.';
    }

    private static function descomponerSesion(string $id): array
    {
        $pos = strrpos($id, ':');

        return $pos === false ? ['', 0] : [substr($id, 0, $pos), (int) substr($id, $pos + 1)];
    }

    public function seleccionarSesion(string $id): void
    {
        $p = (new PropuestasHorarios(DB::connection()))->leer($this->propuesta);
        $s = collect($p['resultado']['sesiones'])->firstWhere('sesion_motor', $id);
        $this->sesion = $id;
        [$aid] = self::descomponerSesion($id);
        $a = collect($p['entrada']['actividades'])->firstWhere('id', $aid);
        if ($a) {
            $this->docenteSesion = (string) ($a['docente_id'] ?? '');
            $this->patron = implode(',', $a['duraciones']);
        }
        if ($s) {
            $this->dia = $s['dia'];
            $this->inicio = sprintf('%02d:00', $s['inicio']);
            $this->ambiente = (string) ($s['ambiente_id'] ?? '');
        }
    }

    public function eliminarSesion(string $id): void
    {
        (new PropuestasHorarios(DB::connection()))->editar(auth()->user(), $this->propuesta, $this->revision, $id, null);
        $this->abrir($this->propuesta);
    }

    public function fijar(string $id, bool $valor): void
    {
        (new PropuestasHorarios(DB::connection()))->fijar(auth()->user(), $this->propuesta, $this->revision, $id, $valor);
        $this->abrir($this->propuesta);
    }

    public function validar(): void
    {
        $this->resultado = (new PropuestasHorarios(DB::connection()))->validar(auth()->user(), $this->propuesta);
        $this->abrir($this->propuesta);
        $this->mensaje = $this->resultado['valida'] ? 'Propuesta validada.' : 'La propuesta requiere correcciones.';
    }

    public function decidir(string $accion): void
    {
        (new PropuestasHorarios(DB::connection()))->decidir(auth()->user(), $this->propuesta, $accion);
        $this->abrir($this->propuesta);
        $this->mensaje = 'Estado actualizado.';
    }

    public function render()
    {
        if (! DB::getSchemaBuilder()->hasTable('gestion_horarios.vacante_sede')) {
            return view('modules.gestion-horarios.actualizacion-pendiente');
        }
        $db = DB::connection();
        $planes = ContextoAcademicoHorarios::planes()->orderBy('codigo')->get();
        $periodos = $db->table('core.periodo_academico')->orderByDesc('fecha_inicio')->get();
        $cursos = $this->etapa === 'vacantes' && ctype_digit($this->plan) ? $db->table('core.curso_plan as cp')->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')->where('cp.id_plan', (int) $this->plan)->whereIn('cp.id_plan', ContextoAcademicoHorarios::planes()->select('id_plan'))->orderBy('cp.ciclo')->orderBy('c.nombre')->get(['cp.id_curso_plan', 'cp.ciclo', 'c.codigo', 'c.nombre', 'c.horas_laboratorio']) : collect();
        $secciones = in_array($this->etapa, ['secciones', 'asignacion'], true) ? $db->table('gestion_horarios.seccion_planificada as s')->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')->where('s.id_periodo', (int) $this->periodo)->where('cp.id_plan', (int) $this->plan)->whereIn('cp.id_plan', ContextoAcademicoHorarios::planes()->select('id_plan'))->where('s.activa', true)->orderBy('s.sede')->orderBy('cp.ciclo')->orderBy('s.codigo')->get(['s.*', 'cp.ciclo', 'c.nombre'])->keyBy('id') : collect();
        $actividades = in_array($this->etapa, ['secciones', 'asignacion'], true) ? $db->table('gestion_horarios.actividad_planificada as a')->whereIn('a.seccion', $secciones->pluck('id'))->orderBy('a.seccion')->orderBy('a.tipo')->get() : collect();
        $docentes = in_array($this->etapa, ['secciones', 'asignacion', 'restricciones', 'horarios'], true) ? $db->table('core.docente as d')->join('core.persona as p', 'p.id_persona', '=', 'd.id_persona')->whereRaw('upper(d.estado)=?', ['ACTIVO'])->orderBy('p.apellido_paterno')->get(['d.id_docente', 'p.nombres', 'p.apellido_paterno'])->keyBy('id_docente') : collect();
        $propuestas = $this->etapa === 'horarios' ? $db->table('gestion_horarios.propuesta_sedes as p')->join('gestion_horarios.horario as h', 'h.id_horario', '=', 'p.id_horario')->where('p.id_periodo', (int) $this->periodo)->orderByDesc('p.creado_en')->get(['p.id', 'p.revision', 'h.version', 'h.estado']) : collect();
        $detalle = $this->etapa === 'horarios' && $this->propuesta !== '' ? (new PropuestasHorarios($db))->leer($this->propuesta) : null;
        $bloques = $this->etapa === 'horarios' && $detalle !== null ? $db->table('gestion_horarios.bloque_horario')->where('id_periodo', (int) $this->periodo)->orderBy('hora_inicio')->get() : collect();
        $restricciones = $this->etapa === 'restricciones' && ctype_digit($this->periodo) ? (new BloqueosAcademicos)->listar(auth()->user(), (int) $this->periodo) : collect();
        $ambientesLista = $this->etapa === 'restricciones' ? $db->table('core.ambiente')->orderBy('codigo')->get(['id_ambiente', 'codigo', 'nombre']) : collect();
        $diagnosticos = collect($this->resultado['secciones'] ?? [])->flatMap(fn ($s) => $s['problemas'] ?? [])->pluck('mensaje')->concat(collect($this->resultado['diagnosticos'] ?? [])->pluck('detalle'))->concat($this->resultado['validacion_operativa']['errores'] ?? [])->filter()->unique()->values();
        if ($detalle) {
            $diagnosticos = $diagnosticos->map(fn ($mensaje) => PropuestasHorarios::mensajeAcademico($detalle['entrada'], $mensaje));
        }

        $preparacion = [];
        if ($this->etapa === 'horarios' && ctype_digit($this->periodo)) {
            $base = $db->table('gestion_horarios.actividad_planificada as a')->join('gestion_horarios.seccion_planificada as s', 's.id', '=', 'a.seccion')->where('s.id_periodo', (int) $this->periodo)->where('s.activa', true)->whereIn('s.id_curso_plan', $db->table('core.curso_plan')->whereIn('id_plan', ContextoAcademicoHorarios::planes()->select('id_plan'))->select('id_curso_plan'));
            $totales = $base->selectRaw('count(*) as total, count(*) filter (where a.docente is null) as pendientes, count(distinct s.id) as secciones')->first();
            $preparacion = ['Secciones' => (int) $totales->secciones, 'Actividades' => (int) $totales->total, 'Sin docente' => (int) $totales->pendientes];
        }
        return view('modules.gestion-horarios.gestion-academica', compact('preparacion', 'planes', 'periodos', 'cursos', 'secciones', 'actividades', 'docentes', 'propuestas', 'detalle', 'bloques', 'restricciones', 'ambientesLista', 'diagnosticos'));
    }
}
