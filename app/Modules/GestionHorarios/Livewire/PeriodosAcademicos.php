<?php

namespace App\Modules\GestionHorarios\Livewire;

use App\Modules\GestionHorarios\Repositories\ConsultaPeriodosRepository;
use App\Modules\GestionHorarios\Services\PlanificacionSedes;
use Illuminate\Database\QueryException;
use App\Modules\GestionHorarios\Services\CalendarioCpSat60;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;

final class PeriodosAcademicos extends Component
{
    public string $buscar = '';

    public string $estado = '';

    public string $detalle = '';

    public function boot(): void
    {
        abort_unless(auth()->check(), 403);
        PlanificacionSedes::administrar(auth()->user());
    }

    public function mount(): void
    {
        $valor = request()->query('periodo', session('gestion_horarios.periodo_seleccionado', ''));
        if ((is_string($valor) || is_int($valor)) && ctype_digit((string) $valor) && strlen((string) $valor) < 19) {
            $this->detalle = (string) $valor;
        }
    }

    public function seleccionar(int $id): void
    {
        abort_unless((new ConsultaPeriodosRepository(DB::connection()))->detalle($id), 404);
        session()->put('gestion_horarios.periodo_seleccionado', $id);
        $this->detalle = (string) $id;
    }

    public bool $formulario = false;
    public ?int $editando = null;
    public string $anio = '';
    public string $tipo = 'I';
    public string $inicio = '';
    public string $fin = '';
    public string $aviso = '';
    public string $motivo = '';
    public bool $confirmarCambio = false;
    public string $advertencia = '';

    public function updated($property): void
    {
        if (in_array($property, ['inicio', 'fin', 'motivo'], true)) {
            $this->confirmarCambio = false;
            $this->advertencia = '';
        }
    }

    public function nuevo(): void
    {
        $this->resetValidation();
        $this->reset('editando', 'inicio', 'fin', 'aviso', 'motivo', 'confirmarCambio', 'advertencia');
        $this->anio = (string) now('America/Lima')->year;
        $this->tipo = 'I';
        $this->formulario = true;
    }

    public function editar(int $id): void
    {
        $this->resetValidation();
        $p = (new ConsultaPeriodosRepository(DB::connection()))->detalle($id);
        abort_unless($p, 404);
        $this->reset('motivo', 'confirmarCambio', 'advertencia');
        $this->editando = $id;
        $this->anio = (string) $p->anio;
        $this->tipo = (string) $p->tipo;
        $this->inicio = (string) $p->fecha_inicio;
        $this->fin = (string) $p->fecha_fin;
        $this->aviso = '';
        $this->formulario = true;
    }

    public function cancelar(): void
    {
        $this->formulario = false;
        $this->resetValidation();
    }

    public function guardar(): void
    {
        PlanificacionSedes::administrar(auth()->user());
        $reglas = ['inicio'=>'required|date_format:Y-m-d', 'fin'=>'required|date_format:Y-m-d|after:inicio'];
        $reglas['motivo'] = 'nullable|string|max:500';
        if ($this->editando === null) {
            $reglas += ['anio'=>'required|integer|min:2000|max:9999', 'tipo'=>'required|in:0,I,II'];
        }
        $this->validate($reglas);
        $semanas = (int) ceil((Carbon::parse($this->inicio)->diffInDays(Carbon::parse($this->fin)) + 1) / 7);
        if ($semanas > 53) {
            throw ValidationException::withMessages(['fin'=>'El periodo no puede superar 53 semanas.']);
        }
        try {
            $id = DB::transaction(function () use ($semanas) {
                $tabla = DB::table('core.periodo_academico');
                if ($this->editando !== null) {
                    $p = $tabla->where('id_periodo', $this->editando)->lockForUpdate()->first();
                    abort_unless($p, 404);
                    if ((string) $p->fecha_inicio === $this->inicio && (string) $p->fecha_fin === $this->fin) {
                        return $this->editando;
                    }
                    $publicado = DB::table('gestion_horarios.horario')->where('id_periodo', $this->editando)
                        ->whereIn('estado', ['PUBLICADO', 'ARCHIVADO'])->exists();
                    $solapado = DB::table('core.periodo_academico')->where('id_periodo', '<>', $this->editando)
                        ->where('fecha_inicio', '<=', $this->fin)->where('fecha_fin', '>=', $this->inicio)->exists();
                    $avisos = [];
                    if (mb_strtoupper($p->estado) === 'CERRADO' || $publicado) {
                        $avisos[] = 'El periodo está cerrado o tiene horarios publicados.';
                    }
                    if ($solapado) {
                        $avisos[] = 'Las fechas coinciden con otro periodo.';
                    }
                    if ($avisos && !$this->confirmarCambio) {
                        $this->advertencia = implode(' ', $avisos).' Confirme el cambio de fechas.';
                        return null;
                    }
                    DB::table('core.periodo_academico')->where('id_periodo', $this->editando)->update(['fecha_inicio'=>$this->inicio,'fecha_fin'=>$this->fin,'numero_semanas'=>$semanas]);
                    DB::table('gestion_horarios.cambio_fechas_periodo')->insert([
                        'id_periodo' => $this->editando,
                        'inicio_anterior' => $p->fecha_inicio, 'fin_anterior' => $p->fecha_fin,
                        'inicio_nuevo' => $this->inicio, 'fin_nuevo' => $this->fin,
                        'semanas_anteriores' => $p->numero_semanas, 'semanas_nuevas' => $semanas,
                        'actor' => auth()->id(), 'motivo' => trim($this->motivo) ?: null,
                    ]);
                    return $this->editando;
                }
                DB::statement('LOCK TABLE core.periodo_academico IN SHARE ROW EXCLUSIVE MODE');
                $codigo = $this->anio.'-'.$this->tipo;
                if ($tabla->where('codigo', $codigo)->exists()) {
                    throw ValidationException::withMessages(['tipo'=>'El periodo ya existe.']);
                }
                if ($this->inicio <= now('America/Lima')->toDateString()) {
                    throw ValidationException::withMessages(['inicio'=>'Seleccione una fecha futura para el nuevo periodo.']);
                }
                // Usar el estado institucional de un periodo futuro existente, si lo hay.
                $estado = DB::table('core.periodo_academico')->where('fecha_inicio','>',now('America/Lima')->toDateString())->whereIn(DB::raw('upper(estado::text)'), ['PLANIFICADO','PROXIMO','PRÓXIMO'])->orderBy('fecha_inicio')->value('estado') ?? 'PLANIFICADO';
                $id = DB::table('core.periodo_academico')->insertGetId(['codigo'=>$codigo,'anio'=>(int)$this->anio,'tipo'=>$this->tipo,'fecha_inicio'=>$this->inicio,'fecha_fin'=>$this->fin,'numero_semanas'=>$semanas,'estado'=>$estado], 'id_periodo');
                DB::table('gestion_horarios.bloque_horario')->insert(array_map(fn ($b) => $b + ['id_periodo'=>$id], CalendarioCpSat60::bloques()));
                DB::table('gestion_horarios.calendario_periodo')->insert(['id_periodo'=>$id,'configuracion'=>json_encode(CalendarioCpSat60::configuracion(), JSON_THROW_ON_ERROR),'version'=>1]);
                return (int) $id;
            });
        } catch (QueryException $e) {
            report($e);
            $this->addError('guardar', 'No se pudo guardar el periodo. Revise las reglas del calendario institucional.');
            return;
        }
        if ($id === null) {
            return;
        }
        $this->seleccionar((int)$id);
        $this->formulario = false;
        $this->aviso = 'Periodo guardado.';
    }

    public function render(): View
    {
        try {
            $repo = new ConsultaPeriodosRepository(DB::connection());
            $periodos = $repo->listar(mb_substr($this->buscar, 0, 80), mb_substr($this->estado, 0, 30));
            $id = ctype_digit($this->detalle) && strlen($this->detalle) < 19 ? (int) $this->detalle : null;
            $detallePeriodo = $id ? $repo->detalle($id) : null;
            $error = false;
        } catch (QueryException $e) {
            report($e);
            $periodos = collect();
            $detallePeriodo = null;
            $error = true;
        }

        return view('modules.gestion-horarios.periodos', compact('periodos', 'detallePeriodo', 'error'));
    }
}
