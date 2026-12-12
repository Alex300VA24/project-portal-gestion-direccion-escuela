<?php

namespace App\Modules\GestionHorarios\Livewire;

use App\Modules\GestionHorarios\Services\PlanificacionSedes;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class CatalogoAmbientesSede extends Component
{
    public string $sede = 'TRUJILLO';
    #[Locked]
    public ?int $edicion = null;
    #[Locked]
    public bool $formulario = false;
    #[Locked]
    public bool $regularizacion = false;
    #[Locked]
    public bool $buscandoExistente = false;
    public string $codigo = '';
    public string $nombre = '';
    public string $tipo = 'AULA';
    public string $capacidad = '';
    public bool $activo = true;
    public string $mensaje = '';

    public function boot(): void
    {
        PlanificacionSedes::administrar(auth()->user());
    }

    public function mount(): void
    {
        $sede = request()->query('sede');
        if (is_string($sede) && isset(PlanificacionSedes::SEDES[$sede])) {
            $this->sede = $sede;
        }
    }

    public function updatedSede(): void
    {
        $this->validate(['sede' => 'required|in:TRUJILLO,VALLE_JEQUETEPEQUE']);
        $this->cancelar();
        $this->mensaje = '';
    }

    public function nuevo(): void
    {
        $this->cancelar();
        $this->formulario = true;
    }

    public function cancelar(): void
    {
        $this->reset('edicion', 'formulario', 'regularizacion', 'buscandoExistente', 'codigo', 'nombre', 'tipo', 'capacidad', 'activo');
        $this->resetValidation();
    }

    private function cargar(object $a): void
    {
        $this->edicion = (int) $a->id_ambiente;
        $this->codigo = (string) $a->codigo;
        $this->nombre = (string) $a->nombre;
        $this->tipo = strtoupper((string) $a->tipo) === 'LABORATORIO' ? 'LAB' : strtoupper((string) $a->tipo);
        $this->capacidad = (string) $a->capacidad;
        $this->activo = strtoupper((string) $a->estado) === 'ACTIVO';
        $this->formulario = true;
    }

    public function editar(int $id): void
    {
        $this->cancelar();
        $a = DB::table('core.ambiente as a')->join('gestion_horarios.ambiente_sede as s', 's.id_ambiente', '=', 'a.id_ambiente')->where('s.sede', $this->sede)->where('a.id_ambiente', $id)->first(['a.*']);
        abort_unless($a, 404);
        $this->cargar($a);
    }

    public function buscarExistente(): void
    {
        $this->cancelar();
        $this->formulario = true;
        $this->buscandoExistente = true;
    }

    public function recuperar(): void
    {
        $this->validate(['codigo' => 'required|string|max:150']);
        $a = DB::table('core.ambiente as a')->leftJoin('gestion_horarios.ambiente_sede as s', 's.id_ambiente', '=', 'a.id_ambiente')->whereRaw('lower(a.nombre) = lower(?)', [trim($this->codigo)])->whereNull('s.id_ambiente')->get(['a.*']);
        if ($a->count() !== 1) {
            $this->addError('codigo', 'No se encontró un único ambiente sin sede con ese nombre.');
            return;
        }
        $this->cargar($a->first());
        $this->regularizacion = true;
        $this->buscandoExistente = false;
    }

    public function guardar(): void
    {
        abort_if($this->buscandoExistente, 422);
        $this->codigo = trim($this->codigo);
        $this->nombre = trim($this->nombre);
        if ($this->regularizacion) {
            $this->validate(['sede' => 'required|in:TRUJILLO,VALLE_JEQUETEPEQUE']);
        } else {
            $this->validate(['sede' => 'required|in:TRUJILLO,VALLE_JEQUETEPEQUE', 'nombre' => 'required|string|max:150', 'tipo' => 'required|in:AULA,LAB', 'capacidad' => 'required|integer|min:1|max:10000']);
        }
        try {
            DB::transaction(function () {
                $datos = [ 'nombre' => $this->nombre, 'tipo' => $this->tipo, 'capacidad' => (int) $this->capacidad, 'estado' => $this->activo ? 'ACTIVO' : 'INACTIVO'];
                if ($this->edicion !== null) {
                    $a = DB::table('core.ambiente')->where('id_ambiente', $this->edicion)->lockForUpdate()->first();
                    abort_unless($a, 404);
                    $s = DB::table('gestion_horarios.ambiente_sede')->where('id_ambiente', $this->edicion)->value('sede');
                    abort_unless($this->regularizacion ? $s === null : $s === $this->sede, 403);
                    if ($this->regularizacion) {
                        // No modificar los datos físicos históricos durante la regularización.
                        DB::table('gestion_horarios.ambiente_sede')->insert(['id_ambiente' => $this->edicion, 'sede' => $this->sede]);
                        return;
                    }
                }
                if ($this->edicion === null) {
                    $datos['codigo'] = 'GH-'.strtoupper(bin2hex(random_bytes(12)));
                    $id = DB::table('core.ambiente')->insertGetId($datos, 'id_ambiente');
                    DB::table('gestion_horarios.ambiente_sede')->insert(['id_ambiente' => $id, 'sede' => $this->sede]);
                } else {
                    DB::table('core.ambiente')->where('id_ambiente', $this->edicion)->update($datos);
                }
            });
        } catch (QueryException $e) {
            report($e);
            $this->addError('codigo', 'No se pudo guardar el ambiente. Revise los datos.');
            return;
        }
        $this->cancelar();
        $this->mensaje = 'Ambiente guardado. Revise las propuestas de horarios afectadas antes de publicar.';
    }

    public function render()
    {
        $disponible = DB::connection()->getSchemaBuilder()->hasTable('gestion_horarios.ambiente_sede');
        $ambientes = $disponible ? DB::table('core.ambiente as a')->join('gestion_horarios.ambiente_sede as s', 's.id_ambiente', '=', 'a.id_ambiente')->where('s.sede', $this->sede)->orderBy('a.codigo')->get(['a.id_ambiente', 'a.codigo', 'a.nombre', 'a.tipo', 'a.capacidad', 'a.estado']) : collect();
        return view('modules.gestion-horarios.catalogo-ambientes-sede', compact('ambientes', 'disponible'));
    }
}
