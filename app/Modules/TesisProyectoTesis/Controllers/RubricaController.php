<?php

namespace App\Modules\TesisProyectoTesis\Controllers;

use App\Modules\TesisProyectoTesis\Models\CriterioRubrica;
use App\Modules\TesisProyectoTesis\Models\Rubrica;
use App\Modules\TesisProyectoTesis\Requests\AccionRubricaRequest;
use App\Modules\TesisProyectoTesis\Requests\GuardarCriterioRequest;
use App\Modules\TesisProyectoTesis\Requests\MoverCriterioRequest;
use App\Modules\TesisProyectoTesis\Requests\PublicarRubricaRequest;
use App\Modules\TesisProyectoTesis\Services\RubricaGestionService;
use App\Modules\TesisProyectoTesis\Services\RubricaService;
use App\Shared\Pagination\CollectionPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pantalla «Rúbrica» del Director: versión vigente, historial y borrador de la versión siguiente.
 * Todas las rutas exigen role:director_escuela y RubricaPolicy::gestionar; las del borrador, además, editar.
 */
final class RubricaController extends BaseController
{
    private const RUTA = 'tesis-proyecto-tesis.director.rubrica';

    public function __construct(
        private readonly RubricaGestionService $gestion,
        private readonly RubricaService $rubricas,
    ) {}

    public function index(Request $request): View
    {
        $this->identidad($request);
        $vigente = $this->rubricas->vigente();
        $historial = $this->gestion->historial();

        return $this->vista($request, 'director.rubrica', [
            'vigente' => $vigente,
            'publicadaPor' => $historial->firstWhere('id_rubrica', $vigente->id_rubrica)?->publicada_por_nombre,
            'criterios' => $this->gestion->activos($vigente),
            'conteo' => $this->gestion->conteo($vigente),
            'versiones' => CollectionPage::make($historial, 20, 'versiones'),
            'borrador' => $this->gestion->borrador(),
        ], 'director', 'rubrica');
    }

    /** Consulta de solo lectura de una versión publicada (vigente o histórica). */
    public function version(Request $request, Rubrica $rubrica): View
    {
        $this->identidad($request);
        Gate::authorize('ver', $rubrica);
        $version = $this->gestion->historial()->firstWhere('id_rubrica', $rubrica->id_rubrica);

        return $this->vista($request, 'director.rubrica-version', [
            'version' => $version,
            'criterios' => $this->gestion->activos($rubrica),
            'conteo' => $this->gestion->conteo($rubrica),
        ], 'director', 'rubrica');
    }

    public function crearBorrador(AccionRubricaRequest $request): RedirectResponse
    {
        $b = $this->gestion->crearBorrador($this->identidad($request));

        return redirect()->route(self::RUTA.'.borrador')
            ->with('status', "Borrador de la versión {$b->version} creado con los criterios de la vigente. Solo tú lo ves hasta que lo publiques.");
    }

    public function borrador(Request $request): View|RedirectResponse
    {
        $this->identidad($request);
        $borrador = $this->gestion->borrador();
        if ($borrador === null) {
            return redirect()->route(self::RUTA)->with('status', 'No hay un borrador en edición. Crea uno para proponer cambios.');
        }
        Gate::authorize('editar', $borrador);

        return $this->vista($request, 'director.rubrica-borrador', [
            'borrador' => $borrador,
            'vigente' => $this->rubricas->vigente(),
            'criterios' => $this->gestion->activos($borrador),
            'quitados' => CollectionPage::make($this->gestion->quitados($borrador), 20, 'quitados'),
            'conteo' => $this->gestion->conteo($borrador),
            'errores' => $this->gestion->erroresPublicacion($borrador),
            'enCurso' => $this->rubricas->verificacionesEnCurso(),
            'secciones' => $this->gestion->secciones(),
            'aplica' => CriterioRubrica::APLICA,
        ], 'director', 'rubrica');
    }

    public function agregar(GuardarCriterioRequest $request): RedirectResponse
    {
        $this->identidad($request);
        $c = $this->gestion->agregar($this->borradorActual(), $request->validated());

        return $this->alBorrador("Criterio {$c->orden} agregado.", $c);
    }

    public function actualizar(GuardarCriterioRequest $request, CriterioRubrica $criterio): RedirectResponse
    {
        $this->identidad($request);
        $c = $this->gestion->actualizar($criterio, $request->validated());

        return $this->alBorrador("Criterio {$c->orden} actualizado.", $c);
    }

    public function mover(MoverCriterioRequest $request, CriterioRubrica $criterio): RedirectResponse
    {
        $this->identidad($request);
        $this->gestion->mover($criterio, $request->validated('direccion'));

        return $this->alBorrador('Orden actualizado.', $criterio);
    }

    public function quitar(AccionRubricaRequest $request, CriterioRubrica $criterio): RedirectResponse
    {
        $this->identidad($request);
        $this->gestion->quitar($criterio);

        return redirect()->route(self::RUTA.'.borrador')->with('status', 'Criterio quitado de la versión nueva. Puedes restaurarlo desde «Criterios quitados».');
    }

    public function restaurar(AccionRubricaRequest $request, CriterioRubrica $criterio): RedirectResponse
    {
        $this->identidad($request);
        $this->gestion->restaurar($criterio);

        return $this->alBorrador('Criterio restaurado al final de la lista.', $criterio);
    }

    public function descartar(AccionRubricaRequest $request): RedirectResponse
    {
        $this->identidad($request);
        $borrador = $this->borradorActual();
        $this->gestion->descartar($borrador);

        return redirect()->route(self::RUTA)->with('status', "Borrador de la versión {$borrador->version} descartado. La rúbrica vigente no cambió.");
    }

    public function publicar(PublicarRubricaRequest $request): RedirectResponse
    {
        $r = $this->gestion->publicar($this->borradorActual(), $this->identidad($request), $request->validated('nota'));

        return redirect()->route(self::RUTA)
            ->with('status', "Versión {$r->version} publicada: es la rúbrica vigente. Se avisó a los asesores y jurados activos.");
    }

    private function borradorActual(): Rubrica
    {
        $borrador = $this->gestion->borrador();
        abort_if($borrador === null, 404);
        Gate::authorize('editar', $borrador);

        return $borrador;
    }

    private function alBorrador(string $mensaje, CriterioRubrica $criterio): RedirectResponse
    {
        return redirect()->to(route(self::RUTA.'.borrador').'#criterio-'.$criterio->uuid)->with('status', $mensaje);
    }
}
