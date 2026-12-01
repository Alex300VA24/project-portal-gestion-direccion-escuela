<?php

namespace App\Modules\Cotecu\Controllers;

use App\Modules\Cotecu\Models\Registro;
use App\Modules\Cotecu\Models\RevisionPlan;
use App\Modules\Cotecu\Models\Silabo;
use App\Modules\Cotecu\Services\ArchivoService;
use App\Modules\Cotecu\Services\CotecuService;
use App\Shared\Controllers\ModuleController;
use App\Shared\Models\Core\PlanEstudios;
use App\Shared\Pagination\CollectionPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CotecuController extends ModuleController
{
    protected const MODULE = 'COTECU';

    protected const SCHEMA = 'cotecu';

    protected const VIEW = 'modules.cotecu.index';

    public function __construct(
        private readonly CotecuService $service,
        private readonly ArchivoService $archivos,
    ) {}

    /**
     * Portada del módulo: el indicador de sílabos aprobados antes del
     * inicio del semestre se calcula solo para quien puede ver la
     * lista de sílabos (director de escuela y secretaría); el profesor
     * con sílabos a cargo ve en cambio sus cursos del semestre Activo
     * con el estado de su sílabo (solo lectura); el resto ve el estado
     * vacío de siempre.
     */
    public function index(): View
    {
        $indicador = auth()->user()?->can('cotecu.silabo.list')
            ? $this->service->indicadorSilabosAprobados()
            : null;

        $cursosProfesor = auth()->user()?->can('cotecu.silabo.upload')
            ? $this->service->resumenCursosProfesor()
            : null;

        return view(static::VIEW, [
            'module' => static::MODULE,
            'schema' => static::SCHEMA,
            'indicador' => $indicador,
            'cursosProfesor' => $cursosProfesor,
        ]);
    }

    /**
     * Listado general de sílabos (director y secretaría), con selector
     * de semestre y de ciclo. Solo muestra los sílabos ya Validados.
     *
     * Las opciones de ciclo dependen del semestre elegido (impares en
     * -I, pares en -II y siempre Especial); un valor heredado de otro
     * semestre se ignora y la lista se muestra sin filtrar.
     *
     * Para quien tiene permiso de revisión, la cola se carga con el
     * mismo método de la pantalla Revisar sílabos: el aviso de la
     * cabecera cuenta exactamente lo que esa opción mostraría.
     */
    public function silabos(Request $request): View
    {
        $periodos = $this->service->periodos();
        $actual = $this->service->periodoActual();
        $seleccion = $periodos->firstWhere('codigo', $request->query('periodo')) ?? $actual;

        $ciclos = $this->service->ciclosDePeriodo($seleccion?->codigo);
        $ciclo = $request->query('ciclo');
        $ciclo = is_string($ciclo) && array_key_exists($ciclo, $ciclos) ? $ciclo : '';

        return view('modules.cotecu.silabos', [
            'module' => static::MODULE,
            'schema' => static::SCHEMA,
            'periodos' => $periodos,
            'periodoSeleccionado' => $seleccion,
            'ciclos' => $ciclos,
            'cicloSeleccionado' => $ciclo,
            'silabos' => CollectionPage::make($this->service->silabosValidados($seleccion, $ciclo)),
        ]);
    }

    /**
     * Sílabos del profesor con selector de semestre y botón de subida.
     * El selector del formulario carga solo sus secciones del periodo
     * activo: nadie puede subir un sílabo de un curso ajeno.
     */
    public function misSilabos(Request $request): View
    {
        $periodos = $this->service->periodos();
        $actual = $this->service->periodoActual();
        $seleccion = $periodos->firstWhere('codigo', $request->query('periodo')) ?? $actual;
        $periodoActivo = $this->service->periodoActivo();

        return view('modules.cotecu.mis-silabos', [
            'module' => static::MODULE,
            'schema' => static::SCHEMA,
            'periodos' => $periodos,
            'periodoSeleccionado' => $seleccion,
            'periodoActivo' => $periodoActivo,
            'hayPeriodoActivo' => $periodoActivo !== null,
            'silabos' => $this->service->misSilabos($seleccion?->id_periodo),
            'secciones' => $this->service->seccionesDelProfesor($periodoActivo?->id_periodo),
        ]);
    }

    /**
     * Registra un sílabo ya visado del profesor en estado Validado.
     *
     * El curso debe ser una de sus secciones en el periodo activo (la
     * misma lista que alimenta el selector) y el PDF obligatorio se
     * guarda en disco privado en cotecu/silabos/<periodo>/. No hay
     * ciclo de revisión en el módulo: el visado lo emite la
     * plataforma de la universidad.
     */
    public function storeSilabo(Request $request): RedirectResponse
    {
        $datos = $request->validate(
            [
                'id_curso_plan' => ['required', 'integer'],
                'version' => ['required', 'integer', 'min:1'],
                'archivo' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.ArchivoService::MAX_KB],
            ],
            [
                'id_curso_plan.required' => 'Selecciona el curso del sílabo.',
                'id_curso_plan.integer' => 'El curso seleccionado no es válido.',
                'version.required' => 'Indica la versión del documento.',
                'version.integer' => 'La versión debe ser un número entero.',
                'version.min' => 'La versión debe ser al menos 1.',
                'archivo.required' => 'Adjunta el PDF del sílabo visado.',
                'archivo.file' => 'El archivo debe ser un PDF válido.',
                'archivo.mimes' => 'El archivo debe estar en formato PDF.',
                'archivo.mimetypes' => 'El archivo debe estar en formato PDF.',
                'archivo.max' => 'El PDF no puede superar los 10 MB.',
            ],
            [
                'id_curso_plan' => 'curso',
                'version' => 'versión',
                'archivo' => 'archivo PDF',
            ],
        );

        $idProfesor = $this->service->idUsuarioActual();
        $periodoActivo = $this->service->periodoActivo();

        $esSuSeccion = $periodoActivo !== null
            && $idProfesor !== null
            && $this->service
                ->seccionesDelProfesor((int) $periodoActivo->id_periodo)
                ->contains('id_curso_plan', (int) $datos['id_curso_plan']);

        if (! $esSuSeccion) {
            return redirect()
                ->route('cotecu.mis-silabos')
                ->withErrors(['id_curso_plan' => 'Selecciona uno de tus cursos asignados en el periodo activo.']);
        }

        $this->service->registrarSilabo(
            (int) $datos['id_curso_plan'],
            (int) $periodoActivo->id_periodo,
            $idProfesor,
            (int) $datos['version'],
            $request->file('archivo'),
        );

        return redirect()
            ->route('cotecu.mis-silabos')
            ->with('exito', 'Sílabo visado registrado.');
    }

    /**
     * PDF del sílabo del profesor en sesión (?descarga=1 lo adjunta):
     * solo sus propios sílabos; cualquier otro responde 404.
     */
    public function archivoSilaboPropio(Silabo $silabo, Request $request): StreamedResponse
    {
        $idUsuario = $this->service->idUsuarioActual();

        abort_if($idUsuario === null || (int) $silabo->id_profesor !== $idUsuario, 404);

        return $this->archivos->respuesta($silabo->archivo_url, $request->boolean('descarga'));
    }

    /**
     * PDF de cualquier sílabo visado del listado (?descarga=1 lo adjunta).
     */
    public function archivoSilabo(Silabo $silabo, Request $request): StreamedResponse
    {
        return $this->archivos->respuesta($silabo->archivo_url, $request->boolean('descarga'));
    }

    /**
     * PDF del plan curricular del listado (?descarga=1 lo adjunta).
     */
    public function archivoPlan(Registro $registro, Request $request): StreamedResponse
    {
        return $this->archivos->respuesta($registro->archivo_url, $request->boolean('descarga'));
    }

    /**
     * Planes curriculares aprobados: el listado que ven todos los
     * perfiles con permiso de lista, sin selector de semestre (los
     * planes no tienen id_periodo).
     *
     * Para quien tiene permiso de revisión, la cola se carga con el
     * mismo método de la pantalla Revisar planes: el aviso de la
     * cabecera cuenta exactamente lo que esa opción mostraría.
     */
    public function planes(): View
    {
        return view('modules.cotecu.planes', [
            'module' => static::MODULE,
            'schema' => static::SCHEMA,
            'planes' => CollectionPage::make($this->service->planes()),
            'porRevisar' => $this->planesPorRevisar(),
        ]);
    }

    /**
     * Mis planes: los documentos del plan curricular en cualquier
     * estado, que la vista agrupa en aprobado, pendiente y observado.
     * Es la pantalla de quien sube planes (plan.upload) y la única
     * desde la que se puede subir uno nuevo.
     */
    public function misPlanes(): View
    {
        return view('modules.cotecu.mis-planes', [
            'module' => static::MODULE,
            'schema' => static::SCHEMA,
            'planes' => $this->service->misPlanes(),
            'planesEstudio' => $this->service->planesEstudio(),
            'porRevisar' => $this->planesPorRevisar(),
        ]);
    }

    /**
     * Documentos oficiales: el respaldo en papel de los flujos del
     * módulo. Entra todo el que ve COTECU (cotecu.view) y el servicio
     * filtra los documentos cuyo permiso owna cada perfil: hoy solo el
     * director de escuela ve los enlaces, el resto encuentra el
     * placeholder «Aún no hay documentos oficiales».
     */
    public function documentosOficiales(): View
    {
        return view('modules.cotecu.documentos-oficiales', [
            'module' => static::MODULE,
            'schema' => static::SCHEMA,
            'documentos' => CollectionPage::make($this->service->documentosOficiales()),
        ]);
    }

    /**
     * Aviso de la cola de Revisar planes para las pantallas de listado:
     * solo para quien puede revisar; el resto no tiene esa opción en
     * el menú lateral y el aviso no le serviría de nada.
     */
    private function planesPorRevisar(): ?int
    {
        return auth()->user()?->can('cotecu.plan.review')
            ? $this->service->colaRevisionPlanes()->count()
            : null;
    }

    /**
     * Registra un plan curricular en estado Pendiente.
     *
     * El PDF es obligatorio: se guarda en disco privado en
     * cotecu/plan-curricular/. Vuelve a Mis planes, que es donde vive
     * el formulario y donde se ven los tres estados.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate(
            [
                'id_plan' => ['required', 'integer', Rule::exists(PlanEstudios::class, 'id_plan')],
                'version' => ['required', 'integer', 'min:1'],
                'archivo' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.ArchivoService::MAX_KB],
            ],
            [
                'id_plan.required' => 'Selecciona un plan de estudios.',
                'id_plan.integer' => 'El plan de estudios seleccionado no es válido.',
                'id_plan.exists' => 'El plan de estudios seleccionado no existe.',
                'version.required' => 'Indica la versión del documento.',
                'version.integer' => 'La versión debe ser un número entero.',
                'version.min' => 'La versión debe ser al menos 1.',
                'archivo.required' => 'Adjunta el PDF del plan curricular.',
                'archivo.file' => 'El archivo debe ser un PDF válido.',
                'archivo.mimes' => 'El archivo debe estar en formato PDF.',
                'archivo.mimetypes' => 'El archivo debe estar en formato PDF.',
                'archivo.max' => 'El PDF no puede superar los 10 MB.',
            ],
            [
                'id_plan' => 'plan de estudios',
                'version' => 'versión',
                'archivo' => 'archivo PDF',
            ],
        );

        $plan = PlanEstudios::query()->findOrFail($datos['id_plan']);

        $this->service->registrarPlanCurricular(
            (int) $plan->id_plan,
            (string) $plan->codigo,
            (string) $plan->nombre,
            (int) $datos['version'],
            $request->file('archivo'),
        );

        return redirect()
            ->route('cotecu.mis-planes')
            ->with('exito', 'Plan curricular registrado en estado Pendiente.');
    }

    /**
     * Cola de revisión de planes para el director de escuela: al
     * abrirla se crean (si hace falta) los registros de revisión de
     * los planes Pendiente y se listan con su plan, año y versión.
     */
    public function revisionesPlanes(): View
    {
        $cola = $this->service->colaRevisionPlanes();

        return view('modules.cotecu.revisar-planes', [
            'module' => static::MODULE,
            'schema' => static::SCHEMA,
            'cola' => CollectionPage::make($cola),
            'anioPlan' => $cola->first()?->plan_anio,
        ]);
    }

    /**
     * Pantalla de marcado de una revisión de plan: el documento a la
     * izquierda (lector de PDF embebido) y la lista de cotejo a la
     * derecha, con un checkbox por ítem.
     *
     * Una revisión ya cerrada se reabre en solo lectura: mismos ítems
     * con su marcado guardado y sin botón de guardado.
     */
    public function revisarPlan(RevisionPlan $revision): View
    {
        $detalle = $this->service->detalleRevisionPlan((int) $revision->id);

        return view('modules.cotecu.revisar-plan', [
            'module' => static::MODULE,
            'schema' => static::SCHEMA,
            'revision' => $detalle ?? $revision,
            'items' => $this->service->itemsDeRevisionPlan($revision),
            'resultados' => $this->service->resultadosDeRevisionPlan((int) $revision->id),
            'cerrada' => $revision->estado_final !== 'Pendiente',
        ]);
    }

    /**
     * Guarda el marcado y cierra la revisión del plan: todos los ítems
     * cumplen → Validado; al menos uno sin marcar → Observado. El
     * estado final se aplica también al plan curricular, que así sale
     * de la cola.
     *
     * Ya no se captura observación por ítem (decisión del director de
     * escuela: los ítems son suficientemente claros), por eso la regla
     * requiredIf desapareció junto con el cuadro de la vista. El campo
     * sigue aceptando texto por si se restaura el template comentado en
     * revisar-plan; un ítem marcado nunca guarda observación (se limpia
     * en el servicio).
     */
    public function storeRevisionPlan(Request $request, RevisionPlan $revision): RedirectResponse
    {
        if ($revision->estado_final !== 'Pendiente') {
            return redirect()
                ->route('cotecu.planes.revisiones')
                ->withErrors(['general' => 'Esta revisión ya fue cerrada.']);
        }

        $items = $this->service->itemsDeRevisionPlan($revision);

        if ($items->isEmpty()) {
            return redirect()
                ->route('cotecu.planes.revisiones')
                ->withErrors(['general' => 'Esta revisión no tiene ítems en su lista de cotejo.']);
        }

        $reglas = [];
        $mensajes = [];

        foreach ($items as $item) {
            $reglas["items.{$item->id}.cumple"] = ['nullable', 'boolean'];
            // El cuadro de observación por ítem se quitó de la vista
            // (template comentado en la pantalla de revisión): sin
            // campo no hay requiredIf. Si se restaura el cuadro, volver
            // a poner Rule::requiredIf(! $request->boolean("items.{$item->id}.cumple"))
            // y el mensaje .required.
            $reglas["items.{$item->id}.observacion"] = ['nullable', 'string', 'max:1500'];
            $mensajes["items.{$item->id}.observacion.max"] = 'La observación no puede superar los 1500 caracteres.';
        }

        $request->validate($reglas, $mensajes);

        $marcas = [];

        foreach ($items as $item) {
            $observacion = $request->input("items.{$item->id}.observacion");

            $marcas[(int) $item->id] = [
                'cumple' => $request->boolean("items.{$item->id}.cumple"),
                'observacion' => is_string($observacion) ? trim($observacion) : null,
            ];
        }

        $estadoFinal = $this->service->cerrarRevisionPlan($revision, $items, $marcas);

        return redirect()
            ->route('cotecu.planes.revisiones')
            ->with('exito', $estadoFinal === 'Validado'
                ? 'Revisión cerrada: el plan fue Validado.'
                : 'Revisión cerrada: el plan fue Observado.');
    }
}
