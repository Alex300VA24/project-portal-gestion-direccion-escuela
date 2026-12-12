<?php

namespace App\Modules\GestionHorarios\Livewire;

use App\Modules\GestionHorarios\Repositories\ConsultaRevisionesRepository;
use App\Modules\GestionHorarios\Services\AmbitoConsultaAdministrativa;
use App\Modules\GestionHorarios\Services\PlanificacionSedes;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

final class RevisionesOferta extends Component
{
    use WithPagination;

    public function boot(): void
    {
        abort_unless(auth()->check(), 403);
        PlanificacionSedes::administrar(auth()->user());
    }

    public function render(): View
    {
        $revisionDisponible = false;
        try {
            $escuelas = (new AmbitoConsultaAdministrativa)->escuelas(auth()->user());
            $contextoPendiente = $escuelas === [];
            $revisiones = collect();
            // El contexto procede del catalogo academico del portal.
            if (! $contextoPendiente) {
                $db = DB::connection();
                $revisionDisponible = $db->getSchemaBuilder()->hasTable('gestion_horarios.revision_oferta_pendiente');
                if ($revisionDisponible) {
                    $revisiones = (new ConsultaRevisionesRepository($db))->pendientes($escuelas, 20);
                }
            }
            $error = false;
        } catch (QueryException $e) {
            report($e);
            $revisiones = collect();
            $contextoPendiente = false;
            $error = true;
        }

        return view('modules.gestion-horarios.revisiones', compact('revisiones', 'error', 'contextoPendiente', 'revisionDisponible'));
    }
}
