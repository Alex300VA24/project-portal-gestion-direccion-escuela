<?php

namespace App\Modules\GestionHorarios\Livewire;

use App\Modules\GestionHorarios\Services\ContextoAcademicoHorarios;
use App\Modules\GestionHorarios\Services\MotorSedes;
use App\Modules\GestionHorarios\Services\PlanificacionSedes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

final class DocentesPorSede extends Component
{
    public string $periodo = '';

    #[Locked]
    public bool $integrado = false;

    #[Locked]
    public bool $soloCalendario = false;

    public bool $mostrarSinCarga = false;

    public string $buscar = '';

    public string $docente = '';

    public array $seleccionDocentes = [];

    public array $seleccionSecciones = [];

    public array $seleccionAmbientes = [];

    public array $poblaciones = [];

    public array $dias = [];

    public string $recesoInicio = '';

    public string $recesoFin = '';

    public string $sede = 'TRUJILLO';

    public string $docenteAsignar = '';

    public string $ambienteEditar = '';

    public string $codigoAmbiente = '';

    public string $nombreAmbiente = '';

    public string $tipoAmbiente = 'AULA';

    public int $capacidadAmbiente = 1;

    public bool $activoAmbiente = true;

    public int $versionAmbiente = 0;

    public string $estudiante = '';

    public string $sedeEstudiante = 'TRUJILLO';

    public array $tiposAsignacion = [];

    public int $segundos = 30;

    public string $mensaje = '';

    #[Locked]
    public array $versiones = [];

    #[Locked]
    public array $resultado = [];

    protected function messages(): array
    {
        return ['required' => 'Complete :attribute.', 'integer' => ':attribute debe ser un entero.', 'in' => 'Seleccione una opcion valida para :attribute.', 'min' => ':attribute no alcanza el valor minimo permitido.', 'regex' => 'Revise el formato de :attribute.'];
    }

    public function boot(): void
    {
        PlanificacionSedes::administrar(auth()->user());
    }

    public function mount(?int $periodo = null, bool $integrado = false, bool $soloCalendario = false): void
    {
        $this->integrado = $integrado;
        $this->soloCalendario = $soloCalendario;
        $valor = $periodo ?? request()->query('periodo', session('gestion_horarios.periodo_seleccionado', ''));
        if (is_scalar($valor) && ctype_digit((string) $valor)) {
            $this->periodo = (string) $valor;
        }
        $this->updatedPeriodo();
    }

    private function periodoId(): int
    {
        $this->validate(['periodo' => 'required|integer|min:1']);
        abort_unless(DB::table('core.periodo_academico')->where('id_periodo', (int) $this->periodo)->exists(), 404);

        return (int) $this->periodo;
    }

    public function updatedPeriodo(): void
    {
        $this->reset('docente', 'seleccionDocentes', 'seleccionSecciones', 'seleccionAmbientes', 'poblaciones', 'versiones', 'resultado', 'mensaje', 'dias', 'recesoInicio', 'recesoFin');
        $this->resetValidation();
        if (! ctype_digit($this->periodo) || ! DB::connection()->getSchemaBuilder()->hasTable('gestion_horarios.calendario_periodo')) {
            return;
        }
        $cal = (new PlanificacionSedes(DB::connection()))->calendario((int) $this->periodo);
        if ($cal) {
            $this->dias = $cal['dias'];
            $this->recesoInicio = sprintf('%02d:00', $cal['receso']['inicio']);
            $this->recesoFin = sprintf('%02d:00', $cal['receso']['fin']);
        }
        if ($this->soloCalendario) return;
        $this->poblaciones = DB::table('gestion_horarios.seccion_sede as ss')->join('core.seccion as s', 's.id_seccion', '=', 'ss.id_seccion')->where('s.id_periodo', (int) $this->periodo)->pluck('ss.poblacion_estimada', 'ss.id_seccion')->all();
    }

    public function guardarCalendario(): void
    {
        $this->validate(['dias' => 'required|array|max:6', 'dias.*' => 'string', 'recesoInicio' => 'required|string', 'recesoFin' => 'required|string']);
        (new PlanificacionSedes(DB::connection()))->guardarCalendario(auth()->user(), $this->periodoId(), $this->dias, $this->recesoInicio, $this->recesoFin);
        $this->mensaje = 'Calendario guardado. Las propuestas requieren una nueva validación.';
    }

    public function habilitar(bool $habilitar): void
    {
        $this->validate(['seleccionDocentes' => 'required|array|max:1000', 'seleccionDocentes.*' => 'integer|min:1']);
        foreach ($this->seleccionDocentes as $id) $this->verificarAsignacion((int)$id);
        (new PlanificacionSedes(DB::connection()))->habilitar(auth()->user(), $this->periodoId(), $this->seleccionDocentes, $habilitar, $this->versiones);
        $this->reset('seleccionDocentes', 'docente', 'resultado');
        $this->mensaje = $habilitar ? 'Docentes habilitados. El día de Valle queda pendiente hasta que sea elegido.' : 'Docentes deshabilitados para Valle. Se conserva su disponibilidad de Trujillo.';
    }

    private function verificarAsignacion(int $id): void
    {
        $periodo = $this->periodoId();
        $planes = ContextoAcademicoHorarios::planes()->select('id_plan');
        $db = DB::connection();
        $planificadas = $db->getSchemaBuilder()->hasTable('gestion_horarios.actividad_planificada');
        $base = $db->table('gestion_horarios.seccion_planificada as s')->join('core.curso_plan as cp','cp.id_curso_plan','=','s.id_curso_plan')->where('s.id_periodo',$periodo)->where('s.activa',true)->whereIn('cp.id_plan',$planes);
        if ($planificadas && (clone $base)->exists()) {
            $valido = $base->join('gestion_horarios.actividad_planificada as a','a.seccion','=','s.id')->where('a.docente',$id)->exists();
        } else {
            $valido = $db->table('gestion_horarios.asignacion_docente as ad')->join('gestion_horarios.actividad_academica as a','a.id_actividad','=','ad.id_actividad')->join('core.seccion as s','s.id_seccion','=','a.id_seccion')->join('core.curso_plan as cp','cp.id_curso_plan','=','s.id_curso_plan')->where('s.id_periodo',$periodo)->whereIn('cp.id_plan',$planes)->where('ad.id_docente',$id)->where('ad.estado','CONFIRMADA')->exists();
        }
        abort_unless($valido && $db->table('core.docente')->where('id_docente',$id)->whereRaw('upper(estado) = ?', ['ACTIVO'])->exists(), 403);
    }

    public function abrirDisponibilidad(int $id): void
    {
        $this->verificarAsignacion($id);
        $this->docente = (string) $id;
        $this->mensaje = '';
    }

    public function cambiarValle(int $id, bool $habilitar): void
    {
        $this->verificarAsignacion($id);
        (new PlanificacionSedes(DB::connection()))->habilitar(auth()->user(), $this->periodoId(), [$id], $habilitar, [$id => $this->versiones[$id] ?? 0]);
        $this->docente = (string) $id;
        $this->mensaje = $habilitar ? 'Seleccione el día y las franjas de Valle.' : 'Habilitación de Valle retirada.';
    }

    public function guardarSecciones(): void
    {
        $this->validate(['seleccionSecciones' => 'required|array|max:1000', 'seleccionSecciones.*' => 'integer|min:1', 'poblaciones' => 'array|max:5000', 'sede' => 'required|in:TRUJILLO,VALLE_JEQUETEPEQUE']);
        (new MotorSedes(DB::connection()))->vincularSecciones(auth()->user(), $this->periodoId(), $this->seleccionSecciones, $this->sede, $this->poblaciones);
        $this->mensaje = 'Secciones vinculadas a la sede. Valide nuevamente las propuestas.';
    }

    public function guardarAmbientes(): void
    {
        $this->validate(['seleccionAmbientes' => 'required|array|max:1000', 'seleccionAmbientes.*' => 'integer|min:1', 'sede' => 'required|in:TRUJILLO,VALLE_JEQUETEPEQUE']);
        (new MotorSedes(DB::connection()))->vincularAmbientes(auth()->user(), $this->seleccionAmbientes, $this->sede);
        $this->mensaje = 'Sede de los ambientes guardada. Valide nuevamente las propuestas.';
    }

    public function editarAmbiente(int $id): void
    {
        $a = DB::table('core.ambiente')->where('id_ambiente', $id)->first();
        abort_unless($a, 404);
        $this->ambienteEditar = (string) $id;
        $this->codigoAmbiente = $a->codigo;
        $this->nombreAmbiente = $a->nombre;
        $this->tipoAmbiente = $a->tipo === 'LABORATORIO' ? 'LAB' : $a->tipo;
        $this->capacidadAmbiente = $a->capacidad;
        $this->activoAmbiente = strtoupper($a->estado) === 'ACTIVO';
    }

    public function guardarAmbiente(): void
    {
        $this->validate(['ambienteEditar' => 'nullable|integer|min:1', 'codigoAmbiente' => 'required|string|max:30', 'nombreAmbiente' => 'required|string|max:150', 'tipoAmbiente' => 'in:AULA,LAB', 'capacidadAmbiente' => 'required|integer|min:1|max:10000']);
        DB::transaction(function () {
            $datos = ['codigo' => $this->codigoAmbiente, 'nombre' => $this->nombreAmbiente, 'tipo' => $this->tipoAmbiente, 'capacidad' => $this->capacidadAmbiente, 'estado' => $this->activoAmbiente ? 'ACTIVO' : 'INACTIVO'];
            if (DB::table('core.ambiente')->where('codigo', $this->codigoAmbiente)->when($this->ambienteEditar !== '', fn ($q) => $q->where('id_ambiente', '<>', (int) $this->ambienteEditar))->exists()) {
                PlanificacionSedes::rechazar('El código de ambiente ya está registrado.');
            }
            if ($this->ambienteEditar !== '') {
                abort_unless(DB::table('core.ambiente')->where('id_ambiente', (int) $this->ambienteEditar)->exists(), 404);
                DB::table('core.ambiente')->where('id_ambiente', (int) $this->ambienteEditar)->update($datos);
            } else {
                $this->ambienteEditar = (string) DB::table('core.ambiente')->insertGetId($datos, 'id_ambiente');
            }
            (new MotorSedes(DB::connection()))->vincularAmbientes(auth()->user(), [(int) $this->ambienteEditar], $this->sede);
        });
        $this->reset('ambienteEditar', 'codigoAmbiente', 'nombreAmbiente', 'tipoAmbiente', 'capacidadAmbiente', 'activoAmbiente');
        $this->versionAmbiente++;
        $this->mensaje = 'Ambiente guardado. Valide nuevamente las propuestas.';
    }

    public function guardarSedeEstudiante(): void
    {
        $this->validate(['estudiante' => 'required|integer|min:1', 'sedeEstudiante' => 'in:TRUJILLO,VALLE_JEQUETEPEQUE']);
        abort_unless(DB::table('core.estudiante as e')->join('core.plan_estudios as p', 'p.id_plan', '=', 'e.id_plan')->where('e.id_estudiante', (int) $this->estudiante)->whereIn('p.id_escuela', ContextoAcademicoHorarios::escuelas())->exists(), 404);
        DB::table('gestion_horarios.estudiante_sede')->updateOrInsert(['id_estudiante' => (int) $this->estudiante], ['sede' => $this->sedeEstudiante]);
        $this->mensaje = 'Sede académica guardada.';
    }

    public function asignarDocente(): void
    {
        $this->validate(['seleccionSecciones' => 'required|array|max:1000', 'seleccionSecciones.*' => 'integer|min:1', 'docenteAsignar' => 'required|integer|min:1', 'tiposAsignacion' => 'required|array|max:3', 'tiposAsignacion.*' => 'in:TEORIA,PRACTICA,LABORATORIO']);
        (new MotorSedes(DB::connection()))->asignarDocente(auth()->user(), $this->periodoId(), $this->seleccionSecciones, (int) $this->docenteAsignar, $this->tiposAsignacion);
        $this->resultado = [];
        $this->mensaje = 'Asignaciones guardadas. Valide nuevamente las propuestas generadas.';
    }

    public function generar(bool $soloRevisar = false): void
    {
        $this->validate(['segundos' => 'required|integer|min:1|max:150']);
        $this->resultado = (new MotorSedes(DB::connection()))->generar(auth()->user(), $this->periodoId(), $this->segundos, $soloRevisar);
    }

    public function revalidar(string $id): void
    {
        abort_unless(Str::isUuid($id), 422);
        $this->resultado = (new MotorSedes(DB::connection()))->revalidar(auth()->user(), $this->periodoId(), $id);
    }

    #[On('disponibilidad-guardada')]
    public function disponibilidadGuardada(): void
    {
        $this->resultado = [];
    }

    public function render()
    {
        $db = DB::connection();
        $migrado = $db->getSchemaBuilder()->hasTable('gestion_horarios.calendario_periodo');
        $periodos = $db->table('core.periodo_academico')->orderByDesc('fecha_inicio')->get(['id_periodo', 'codigo']);
        $valido = $migrado && ctype_digit($this->periodo) && $periodos->contains('id_periodo', (int) $this->periodo);
        if ($this->soloCalendario) {
            $bloques = $valido ? $db->table('gestion_horarios.bloque_horario')->where('id_periodo', (int)$this->periodo)->orderBy('hora_inicio')->get() : collect();
            return view('modules.gestion-horarios.calendario-periodo', compact('migrado','periodos','valido','bloques'));
        }
        $docentes = $secciones = $ambientes = $propuestas = collect();
        $cargas = [];
        $tienePlanificadas = $db->getSchemaBuilder()->hasTable('gestion_horarios.seccion_planificada') && $db->table('gestion_horarios.seccion_planificada')->where('id_periodo', (int) $this->periodo)->where('activa', true)->whereIn('id_curso_plan', $db->table('core.curso_plan')->whereIn('id_plan', ContextoAcademicoHorarios::planes()->select('id_plan'))->select('id_curso_plan'))->exists();
        if ($valido) {
            $docentes = $db->table('core.docente as d')->join('core.persona as p', 'p.id_persona', '=', 'd.id_persona')
                ->leftJoin('gestion_horarios.declaracion_disponibilidad as dd', fn ($j) => $j->on('dd.id_docente', '=', 'd.id_docente')->where('dd.id_periodo', '=', (int) $this->periodo))
                ->whereRaw('upper(d.estado) = ?', ['ACTIVO'])->orderBy('p.apellido_paterno')->orderBy('d.id_docente')
                ->get(['d.id_docente', 'd.codigo_docente', 'p.nombres', 'p.apellido_paterno', 'p.apellido_materno', 'dd.habilitado_valle', 'dd.dia_valle', 'dd.version_configuracion']);
            $this->versiones = $docentes->mapWithKeys(fn ($d) => [$d->id_docente => (int) ($d->version_configuracion ?? 0)])->all();
            $secciones = $db->table('core.seccion as s')->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')
                ->leftJoin('gestion_horarios.seccion_sede as ss', 'ss.id_seccion', '=', 's.id_seccion')->where('s.id_periodo', (int) $this->periodo)->whereIn('cp.id_plan', ContextoAcademicoHorarios::planes()->select('id_plan'))->orderBy('cp.ciclo')->orderBy('c.nombre')->orderBy('s.codigo')
                ->get(['s.id_seccion', 's.codigo', 's.capacidad', 'cp.ciclo', 'cp.id_curso_plan', 'c.nombre', 'ss.sede', 'ss.poblacion_estimada']);
            $ambientes = $db->table('core.ambiente as a')->leftJoin('gestion_horarios.ambiente_sede as sa', 'sa.id_ambiente', '=', 'a.id_ambiente')->orderBy('a.codigo')->get(['a.id_ambiente', 'a.codigo', 'a.nombre', 'a.capacidad', 'a.tipo', 'a.estado', 'sa.sede']);
            $actividades = $db->table('gestion_horarios.asignacion_docente as ad')->join('gestion_horarios.actividad_academica as a', 'a.id_actividad', '=', 'ad.id_actividad')
                ->join('core.seccion as s', 's.id_seccion', '=', 'a.id_seccion')->leftJoin('gestion_horarios.seccion_sede as ss', 'ss.id_seccion', '=', 's.id_seccion')
                ->where('s.id_periodo', (int) $this->periodo)->whereIn('s.id_curso_plan', $db->table('core.curso_plan')->whereIn('id_plan', ContextoAcademicoHorarios::planes()->select('id_plan'))->select('id_curso_plan'))->where('ad.estado', 'CONFIRMADA')->get(['ad.id_docente', 'a.minutos_sesion', 'a.tipo_actividad', 'ss.sede', 'ss.poblacion_estimada']);
            foreach ($actividades as $a) {
                $multiplicador = 1;
                if ($a->tipo_actividad === 'LABORATORIO' && $a->sede && $a->poblacion_estimada) {
                    $aforo = $ambientes->where('sede', $a->sede)->filter(fn ($r) => strtoupper($r->estado) === 'ACTIVO' && in_array(strtoupper($r->tipo), ['LAB', 'LABORATORIO'], true))->max('capacidad');
                    if ($aforo > 0) {
                        $multiplicador = (int) ceil($a->poblacion_estimada / $aforo);
                    }
                }
                $clave = $a->sede ?: 'SIN_SEDE';
                $cargas[$a->id_docente][$clave] = ($cargas[$a->id_docente][$clave] ?? 0) + ($a->minutos_sesion ?? 0) / 60 * $multiplicador;
            }
            $propuestas = $db->table('gestion_horarios.propuesta_sedes')->where('id_periodo', (int) $this->periodo)->orderByDesc('creado_en')->limit(20)->get(['id', 'creado_en', 'resultado', 'entrada']);
            if ($db->getSchemaBuilder()->hasTable('gestion_horarios.actividad_planificada')) {
                $planificadas = $db->table('gestion_horarios.actividad_planificada as a')->join('gestion_horarios.seccion_planificada as s', 's.id', '=', 'a.seccion')->where('s.id_periodo', (int) $this->periodo)->where('s.activa', true)->whereIn('s.id_curso_plan', $db->table('core.curso_plan')->whereIn('id_plan', ContextoAcademicoHorarios::planes()->select('id_plan'))->select('id_curso_plan'))->whereNotNull('a.docente')->get(['a.id', 'a.docente', 'a.horas', 'a.compartida', 's.sede']);
                if ($tienePlanificadas) {
                    $cargas = [];
                }
                foreach ($planificadas->unique(fn ($a) => $a->compartida ?: $a->id) as $a) {
                    $cargas[$a->docente][$a->sede] = ($cargas[$a->docente][$a->sede] ?? 0) + $a->horas;
                }
            }
            $docentes = $docentes->filter(fn ($d) => array_sum($cargas[$d->id_docente] ?? []) > 0)->values();
            $q = mb_strtolower(mb_substr(trim($this->buscar), 0, 120));
            if ($q !== '') {
                $docentes = $docentes->filter(fn ($d) => str_contains(mb_strtolower($d->nombres.' '.$d->apellido_paterno.' '.$d->apellido_materno.' '.$d->codigo_docente), $q));
            }
        }

        $estudiantes = $db->getSchemaBuilder()->hasTable('gestion_horarios.estudiante_sede') ? $db->table('core.estudiante as e')->join('core.persona as p', 'p.id_persona', '=', 'e.id_persona')->join('core.plan_estudios as pe', 'pe.id_plan', '=', 'e.id_plan')->whereIn('pe.id_escuela', ContextoAcademicoHorarios::escuelas())->orderBy('e.codigo_universitario')->get(['e.id_estudiante', 'e.codigo_universitario', 'p.nombres', 'p.apellido_paterno']) : collect();

        return view('modules.gestion-horarios.docentes-por-sede', compact('migrado', 'periodos', 'valido', 'docentes', 'secciones', 'ambientes', 'cargas', 'propuestas', 'estudiantes', 'tienePlanificadas'));
    }
}
