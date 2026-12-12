<?php

namespace App\Modules\Cotecu\Controllers;

use App\Modules\Cotecu\Models\Registro;
use App\Modules\Cotecu\Models\Silabo;
use App\Modules\Cotecu\Services\ArchivoService;
use App\Modules\Cotecu\Services\CotecuService;
use App\Shared\Controllers\ModuleController;
use App\Shared\Pagination\CollectionPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
     * con la marca de sílabo subido (solo lectura); el resto ve la
     * portada vacía de siempre.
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
     * de semestre y de ciclo: todos los sílabos visados del semestre.
     *
     * Las opciones de ciclo dependen del semestre elegido (impares en
     * -I, pares en -II y siempre Especial); un valor heredado de otro
     * semestre se ignora y la lista se muestra sin filtrar.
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
     * Subopción «Construir» del menú Mis sílabos: constructor con
     * campos a la izquierda y previsualización en vivo del sílabo a
     * la derecha (la plantilla vive en el disco privado,
     * silabos/plantilla.html). Mismo permiso que la pantalla de
     * subida.
     */
    public function construirSilabos(): View
    {
        return view('modules.cotecu.construir-silabos', [
            'module' => static::MODULE,
            'schema' => static::SCHEMA,
            'plantilla' => $this->archivos->leer('silabos/plantilla.html'),
        ]);
    }

    /**
     * Registra un sílabo ya visado del profesor.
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
                'archivo' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.ArchivoService::MAX_KB],
            ],
            [
                'id_curso_plan.required' => 'Selecciona el curso del sílabo.',
                'id_curso_plan.integer' => 'El curso seleccionado no es válido.',
                'archivo.required' => 'Adjunta el PDF del sílabo visado.',
                'archivo.file' => 'El archivo debe ser un PDF válido.',
                'archivo.mimes' => 'El archivo debe estar en formato PDF.',
                'archivo.mimetypes' => 'El archivo debe estar en formato PDF.',
                'archivo.max' => 'El PDF no puede superar los 10 MB.',
            ],
            [
                'id_curso_plan' => 'curso',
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
     * Auditoría del plan (botón Auditar): pantalla propia con navbar
     * interno (?vista=malla|competencias). La malla es el HTML
     * guardado en el disco privado, mallas/{anio}.html; competencias
     * es placeholder. Misma pestaña, con breadcrumbs.
     */
    public function auditar(Request $request, Registro $registro): View
    {
        abort_unless($registro->anio !== null, 404);

        $ruta = 'mallas/'.$registro->anio.'.html';
        abort_unless($this->archivos->existe($ruta), 404, 'Malla curricular no disponible.');

        // Pestañas internas de la auditoría: malla (default) y
        // competencias (placeholder hasta que exista su contenido).
        $vista = $request->query('vista', 'malla');
        abort_unless(in_array($vista, ['malla', 'competencias'], true), 404);

        return view('modules.cotecu.auditar', [
            'module' => static::MODULE,
            'schema' => static::SCHEMA,
            'plan' => $registro,
            'vista' => $vista,
            'contenido' => $this->archivos->leer($ruta),
        ]);
    }

    /**
     * Planes curriculares: el listado que ven todos los perfiles con
     * permiso de lista, sin selector de semestre (los planes no tienen
     * id_periodo), ordenado por año de vigencia.
     */
    public function planes(): View
    {
        return view('modules.cotecu.planes', [
            'module' => static::MODULE,
            'schema' => static::SCHEMA,
            'planes' => CollectionPage::make($this->service->planes()),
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
     * Agrega un plan curricular desde la pantalla Planes curriculares.
     *
     * Solo el director de escuela (rol + permiso plan.upload). El
     * formulario trae solo año y PDF: el plan de estudios y el nombre
     * los fija el servicio en código. Vuelve a Planes con el aviso de
     * éxito; si la validación falla, la vista reabre el modal con el
     * primer error.
     */
    public function storePlan(Request $request): RedirectResponse
    {
        $datos = $request->validate(
            [
                'anio' => ['required', 'integer', 'min:1900', 'max:2100'],
                'archivo' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.ArchivoService::MAX_KB],
            ],
            [
                'anio.required' => 'Indica el año en que entró en vigencia.',
                'anio.integer' => 'El año debe ser un número entero.',
                'anio.min' => 'El año debe ser como mínimo 1900.',
                'anio.max' => 'El año no puede ser mayor a 2100.',
                'archivo.required' => 'Adjunta el PDF del plan curricular.',
                'archivo.file' => 'El archivo debe ser un PDF válido.',
                'archivo.mimes' => 'El archivo debe estar en formato PDF.',
                'archivo.mimetypes' => 'El archivo debe estar en formato PDF.',
                'archivo.max' => 'El PDF no puede superar los 10 MB.',
            ],
            [
                'anio' => 'año',
                'archivo' => 'archivo PDF',
            ],
        );

        $this->service->agregarPlanCurricular(
            (int) $datos['anio'],
            $request->file('archivo'),
        );

        return redirect()
            ->route('cotecu.planes.index')
            ->with('exito', 'Plan curricular agregado correctamente.');
    }
}
