<?php

namespace App\Modules\GestionMatriculas\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\GestionMatriculas\Requests\GuardarNotasRequest;
use App\Modules\GestionMatriculas\Services\NotasSeccion;
use App\Modules\GestionMatriculas\Support\Actor;
use App\Modules\GestionMatriculas\Support\Catalogos;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** El docente califica solo las secciones que tiene a cargo. */
final class NotasProfesorController extends Controller
{
    public function secciones(Request $request, NotasSeccion $notas): View
    {
        $actor = Actor::de($request->user());
        abort_if($actor->idDocente === null, 403, 'Tu cuenta no está registrada como docente.');

        return view('modules.gestion-matriculas.profesor.secciones', ['secciones' => $notas->seccionesDelDocente($actor->idDocente)]);
    }

    public function seccion(Request $request, int $seccion, NotasSeccion $notas): View
    {
        $datos = $this->propia($request, $seccion, $notas);

        return view('modules.gestion-matriculas.profesor.seccion', [
            'seccion' => $datos,
            ...$notas->matriz($seccion),
            'cerrada' => $datos->acta === 'Cerrada',
        ]);
    }

    public function componentes(Request $request, int $seccion, NotasSeccion $notas): RedirectResponse
    {
        $this->propia($request, $seccion, $notas);
        try {
            $notas->crearComponentesBase($seccion, Catalogos::COMPONENTES_BASE);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Se crearon los componentes de evaluación.');
    }

    public function guardar(GuardarNotasRequest $request, int $seccion, NotasSeccion $notas): RedirectResponse
    {
        $this->propia($request, $seccion, $notas);
        try {
            $guardadas = $notas->guardar($seccion, $request->validated('notas'), Actor::de($request->user())->exigirUsuario());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return back()->with('status', "Notas guardadas ({$guardadas} registro(s)).");
    }

    public function cerrar(Request $request, int $seccion, NotasSeccion $notas): RedirectResponse
    {
        $this->propia($request, $seccion, $notas);
        try {
            $notas->cerrar($seccion, Actor::de($request->user())->exigirUsuario());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Acta cerrada. Las notas ya no se pueden modificar.');
    }

    private function propia(Request $request, int $seccion, NotasSeccion $notas): object
    {
        $actor = Actor::de($request->user());
        $datos = $notas->seccion($seccion);
        abort_unless($datos && $actor->idDocente !== null && (int) $datos->id_docente_responsable === $actor->idDocente, 404);

        return $datos;
    }
}
