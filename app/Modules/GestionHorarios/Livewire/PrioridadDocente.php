<?php

namespace App\Modules\GestionHorarios\Livewire;

use App\Modules\GestionHorarios\Services\PlanificacionSedes;
use App\Modules\GestionHorarios\Services\PrioridadDocenteInstitucional;
use Illuminate\Database\QueryException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class PrioridadDocente extends Component
{
    #[Locked] public array $orden = [];
    #[Locked] public string $huella = '';
    #[Locked] public int $version = 0;
    public string $candidato = '';
    public string $mensaje = '';

    public function boot(): void { PlanificacionSedes::administrar(auth()->user()); }
    public function mount(): void { if ((new PrioridadDocenteInstitucional)->disponible()) { $this->recargar(); } }
    public function recargar(): void
    {
        $datos = (new PrioridadDocenteInstitucional)->leer(auth()->user());
        $this->orden = $datos['orden']; $this->version = $datos['version']; $this->huella = $datos['huella'];
        $this->candidato = ''; $this->mensaje = ''; $this->resetValidation();
    }
    public function agregar(): void
    {
        $this->validate(['candidato' => 'required|integer|min:1']);
        $datos = (new PrioridadDocenteInstitucional)->leer(auth()->user());
        $id = (int) $this->candidato;
        if (! $datos['docentes']->contains(fn ($d) => (int) $d->id_docente === $id) || in_array($id, $this->orden, true)) {
            $this->addError('ordenPrioridad', 'Seleccione un docente activo que no esté en la cola.'); return;
        }
        $this->orden[] = $id; $this->candidato = ''; $this->mensaje = '';
    }
    public function mover(int $id, int $paso): void
    {
        if (! in_array($paso, [-1, 1], true)) { return; }
        $i = array_search($id, $this->orden, true);
        if ($i === false || ! isset($this->orden[$i + $paso])) { return; }
        [$this->orden[$i], $this->orden[$i + $paso]] = [$this->orden[$i + $paso], $this->orden[$i]];
        $this->mensaje = '';
    }
    public function quitar(int $id): void { $this->orden = array_values(array_filter($this->orden, fn ($x) => $x !== $id)); $this->mensaje = ''; }
    public function cargarReferencia(): void
    {
        $datos = (new PrioridadDocenteInstitucional)->leer(auth()->user());
        $normalizar = fn ($s) => preg_replace('/\s+/', ' ', strtoupper(trim(\Illuminate\Support\Str::ascii($s))));
        $referencia = [
            'JORGE LUIS GUTIERREZ GUTIERREZ',
            'JOSE ANTONIO RODRIGUEZ MELQUIADES',
            'YENNY MILAGRITOS SIFUENTES DIAZ',
            'CARLOS ENRIQUE CASTILLO DIESTRA',
            'JOSE GABRIEL CRUZ SILVA',
            'EDWIN RAUL MENDOZA TORRES',
            'JUAN ORLANDO SALAZAR CAMPOS',
            'ANTHONY JOSE GOMEZ MORALES',
            'JOSE LUIS PERALTA LUJAN',
            'RICARDO MANUEL GUEVARA RUIZ',
            'IRIS AUREA CRUZ FLORIAN',
            'LIZ SOFIA RAYMUNDA PEDRO HUAMAN',
            'VICTOR JAIME POLO ROMERO',
            'CELESTINO MEDARDO QUISPE VARON',
            'JORGE DAVID BRAVO ESCALANTE',
            'CRISTIAN ARAUJO GONZALEZ',
            'JUAN FRANCISCO PACHECO TORRES',
            'LOURDES NATHALIE CAJACHUAN TERRONES DE CORONEL',
            'JORGE LUIS ALVARADO RAMOS',
            'MANUEL RIGELDER ABANTO CORCUERA',
            'YOSIP URQUIZO GOMEZ',
            'WILMER AUFREDY APAZA CHAVEZ',
            'MAX LEOVIGILDO CASTRO RODRIGUEZ'
        ];
        $orden = []; $faltantes = [];
        foreach ($referencia as $nombre) {
            $coincidencias = $datos['docentes']->filter(fn ($d) => $normalizar($d->nombres.' '.$d->apellido_paterno.' '.$d->apellido_materno) === $normalizar($nombre));
            if ($coincidencias->count() !== 1) { $faltantes[] = $nombre; continue; }
            $orden[] = (int) $coincidencias->first()->id_docente;
        }
        if ($faltantes) { $this->addError('ordenPrioridad', 'No se pudo identificar inequívocamente: '.implode('; ', $faltantes).'. No se cambió el orden.'); return; }
        $this->orden = $orden; $this->mensaje = 'Referencia cargada en el borrador. Revise y guarde el orden.';
    }
    public function guardar(): void
    {
        abort_unless($this->huella !== '', 422);
        try {
            (new PrioridadDocenteInstitucional)->guardar(auth()->user(), $this->huella, $this->orden);
            $this->recargar(); $this->mensaje = 'Orden guardado.';
        } catch (QueryException $e) {
            report($e); $this->addError('ordenPrioridad', 'No se pudo guardar la cola.');
        }
    }
    public function render(): View
    {
        $servicio = new PrioridadDocenteInstitucional;
        $disponible = $servicio->disponible();
        $datos = $disponible ? $servicio->leer(auth()->user()) : ['docentes' => collect(), 'orden' => [], 'huella' => ''];
        $docentes = $datos['docentes']->keyBy('id_docente');
        $candidatos = $docentes->reject(fn ($d) => in_array((int) $d->id_docente, $this->orden, true));
        $cambioRemoto = $disponible && $this->huella !== $datos['huella'];
        $modificado = $this->orden !== $datos['orden'];
        return view('modules.gestion-horarios.prioridad-docente', compact('disponible', 'docentes', 'candidatos', 'cambioRemoto', 'modificado'));
    }
}
