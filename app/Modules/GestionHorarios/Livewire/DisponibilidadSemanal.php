<?php

namespace App\Modules\GestionHorarios\Livewire;

use App\Modules\GestionHorarios\Services\PlanificacionSedes;
use App\Modules\GestionHorarios\Services\ConsultaDisponibilidadPropia;
use App\Modules\GestionHorarios\Services\PresentacionPropuesta;
use App\Modules\GestionHorarios\Services\PropuestasHorarios;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class DisponibilidadSemanal extends Component
{
    #[Locked]
    public int $periodo;

    #[Locked]
    public int $docente;

    #[Locked]
    public int $version = 0;

    #[Locked]
    public bool $habilitado = false;

    public string $dia = '';

    public array $trujillo = [];

    public array $valle = [];

    public string $mensaje = '';

    public function mount(int $periodo, ?int $docente = null): void
    {
        $this->periodo = $periodo;
        $this->docente = $docente ?? $this->servicio()->docentePropio(auth()->user());
        $this->cargar();
    }

    private function servicio(): PlanificacionSedes
    {
        return new PlanificacionSedes(DB::connection());
    }

    public function cargar(): void
    {
        $d = $this->servicio()->leer(auth()->user(), $this->periodo, $this->docente);
        $this->version = $d['version'];
        $this->habilitado = $d['habilitado'];
        $this->dia = $d['dia'];
        $this->trujillo = $d['trujillo'];
        $this->valle = $d['valle'];
        $this->resetValidation();
    }

    public function updatedDia(): void
    {
        $this->valle = [];
        $this->mensaje = '';
    }

    public function guardar(): void
    {
        $this->validate(['dia' => 'string|max:10', 'trujillo' => 'array|max:1000', 'trujillo.*' => 'string|max:40', 'valle' => 'array|max:200', 'valle.*' => 'string|max:40']);
        $this->servicio()->guardar(auth()->user(), $this->periodo, $this->docente, $this->version, $this->dia, $this->trujillo, $this->valle);
        $this->cargar();
        $this->mensaje = 'Disponibilidad guardada.';
        $this->dispatch('disponibilidad-guardada');
    }

    public function render()
    {
        $this->servicio()->autorizarDocente(auth()->user(), $this->docente);
        $tieneAsignaciones = (new ConsultaDisponibilidadPropia(DB::connection()))->tieneAsignaciones($this->periodo, $this->docente);
        if (! $tieneAsignaciones) {
            return view('modules.gestion-horarios.disponibilidad-semanal', ['tieneAsignaciones' => false]);
        }
        $dias = $this->servicio()->diasDisponibilidad($this->periodo);
        $bloques = DB::table('gestion_horarios.bloque_horario')->where('id_periodo', $this->periodo)->orderBy('hora_inicio')->get();
        $asignadas = DB::table('gestion_horarios.detalle_horario as dh')->join('gestion_horarios.horario as h', 'h.id_horario', '=', 'dh.id_horario')
            ->join('gestion_horarios.actividad_academica as a', 'a.id_actividad', '=', 'dh.id_actividad')
            ->join('gestion_horarios.asignacion_docente as ad', 'ad.id_actividad', '=', 'a.id_actividad')
            ->where('h.id_periodo', $this->periodo)->whereIn('h.estado', ['APROBADO', 'PUBLICADO'])->where('ad.id_docente', $this->docente)->where('ad.estado', 'CONFIRMADA')
            ->get(['a.dia_semana', 'a.hora_inicio', 'a.hora_fin']);
        if (DB::getSchemaBuilder()->hasTable('gestion_horarios.propuesta_sedes')) {
            $ids = DB::table('gestion_horarios.propuesta_sedes as p')->join('gestion_horarios.horario as h', 'h.id_horario', '=', 'p.id_horario')->where('h.id_periodo', $this->periodo)->whereIn('h.estado', ['APROBADO', 'PUBLICADO'])->pluck('p.id');
            foreach ($ids as $id) {
                $p = (new PropuestasHorarios(DB::connection()))->leer($id);
                $sesiones = (new PresentacionPropuesta(DB::connection()))->datos($p, ['docente' => (string) $this->docente])['sesiones'];
                $asignadas = $asignadas->concat($sesiones)->unique(fn ($s) => $s->dia_semana.'|'.$s->hora_inicio.'|'.$s->hora_fin)->values();
            }
        }

        return view('modules.gestion-horarios.disponibilidad-semanal', ['tieneAsignaciones' => true, 'dias' => $dias, 'bloques' => $bloques, 'asignadas' => $asignadas]);
    }
}
