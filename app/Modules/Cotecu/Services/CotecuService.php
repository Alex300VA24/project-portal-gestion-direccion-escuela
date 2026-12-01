<?php

namespace App\Modules\Cotecu\Services;

use App\Modules\Cotecu\Models\DocumentoOficial;
use App\Modules\Cotecu\Models\Registro;
use App\Modules\Cotecu\Models\RevisionPlan;
use App\Modules\Cotecu\Models\Silabo;
use App\Shared\Models\Core\PeriodoAcademico;
use App\Shared\Models\Core\PlanEstudios;
use App\Shared\Models\Core\Seccion;
use App\Shared\Models\Seguridad\Usuario;
use App\Shared\Services\ModuleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CotecuService extends ModuleService
{
    public function __construct(private readonly ArchivoService $archivos) {}

    /**
     * Todos los periodos académicos, del más reciente al más antiguo.
     *
     * @return Collection<int, PeriodoAcademico>
     */
    public function periodos(): Collection
    {
        return PeriodoAcademico::query()
            ->orderByDesc('anio')
            ->orderByDesc('fecha_inicio')
            ->get();
    }

    /**
     * Periodo Activo, si existe: el único en el que se puede subir un
     * sílabo.
     */
    public function periodoActivo(): ?PeriodoAcademico
    {
        return PeriodoAcademico::query()
            ->where('estado', 'Activo')
            ->orderByDesc('fecha_inicio')
            ->first();
    }

    /**
     * Periodo de contexto de las pantallas: el Activo; si no hay, el más
     * reciente. Así la vista nunca queda sin semestre que mostrar.
     */
    public function periodoActual(): ?PeriodoAcademico
    {
        return $this->periodoActivo() ?? $this->periodos()->first();
    }

    /**
     * Indicador principal de COTECU: sílabos del periodo activo subidos
     * antes de la fecha de inicio de ese periodo, sobre el total de
     * cursos que se dictan en el periodo (no sobre los sílabos que ya
     * existen: así se ve también cuántos cursos aún no tienen).
     *
     * La fecha de referencia es cotecu.silabos.updated_at: la escribe
     * la subida del sílabo y no se mueve después (cada versión es una
     * fila nueva). El indicador se apoya en la confianza de que el
     * profesor sube el sílabo en cuanto la universidad lo visa.
     * updated_at nulo —filas antiguas sin timestamps— no cuenta como
     * subido a tiempo.
     *
     * @return array{periodo: PeriodoAcademico, cursos: int, aTiempo: int, porcentaje: float}|null null sin periodo activo
     */
    public function indicadorSilabosAprobados(): ?array
    {
        $periodo = $this->periodoActivo();

        if ($periodo === null) {
            return null;
        }

        $aprobados = Silabo::query()
            ->where('id_periodo', $periodo->id_periodo)
            ->where('estado', 'Validado')
            ->get(['id', 'updated_at']);

        $aTiempo = $aprobados->filter(
            fn (Silabo $silabo): bool => $silabo->updated_at !== null
                && $silabo->updated_at->lt($periodo->fecha_inicio)
        )->count();

        // Cursos del semestre activo: cada sección aporta su curso y
        // un curso con varias secciones cuenta una sola vez.
        $cursos = Seccion::query()
            ->where('id_periodo', $periodo->id_periodo)
            ->distinct()
            ->count('id_curso_plan');

        return [
            'periodo' => $periodo,
            'cursos' => $cursos,
            'aTiempo' => $aTiempo,
            'porcentaje' => $cursos > 0 ? round($aTiempo * 100 / $cursos, 1) : 0.0,
        ];
    }

    /**
     * Portada del profesor: los cursos del semestre Activo a su cargo,
     * en orden alfabético, con marca de si cada uno ya tiene sílabo
     * subido. Es una lectura puramente visual (stub): no ejecuta
     * acciones sobre los cursos.
     *
     * «Subido» se decide por los datos estructurados (id_profesor +
     * id_curso_plan + periodo en cotecu.silabos), nunca por el nombre
     * del archivo que sube el profesor: cada uno le pone el suyo.
     *
     * @return array{periodo: PeriodoAcademico, cursos: SupportCollection<int, object>, total: int, subidos: int, porcentaje: float}|null
     */
    public function resumenCursosProfesor(): ?array
    {
        $idUsuario = $this->idUsuarioActual();
        $periodo = $this->periodoActivo();

        if ($idUsuario === null || $periodo === null) {
            return null;
        }

        $idsSubidos = DB::table('cotecu.silabos')
            ->where('id_periodo', $periodo->id_periodo)
            ->where('id_profesor', $idUsuario)
            ->pluck('id_curso_plan')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $cursos = $this->seccionesDelProfesor((int) $periodo->id_periodo)
            ->map(fn (Seccion $seccion): object => (object) [
                'id_curso_plan' => $seccion->id_curso_plan,
                'curso_codigo' => $seccion->curso_codigo,
                'curso_nombre' => $seccion->curso_nombre,
                'seccion_codigo' => $seccion->seccion_codigo,
                'ciclo' => $seccion->ciclo,
                'subido' => in_array((int) $seccion->id_curso_plan, $idsSubidos, true),
            ])
            ->sortBy(fn (object $curso): string => mb_strtolower($curso->curso_nombre))
            ->values();

        $subidos = $cursos->where('subido', true)->count();
        $total = $cursos->count();

        return [
            'periodo' => $periodo,
            'cursos' => $cursos,
            'total' => $total,
            'subidos' => $subidos,
            'porcentaje' => $total > 0 ? round($subidos * 100 / $total, 1) : 0.0,
        ];
    }

    /**
     * Solo un periodo Activo habilita la subida de sílabos.
     */
    public function hayPeriodoActivo(): bool
    {
        return $this->periodoActivo() !== null;
    }

    /**
     * id_usuario en seguridad.usuario de la cuenta con sesión iniciada.
     *
     * Puente: public.users.email ↔ seguridad.usuario.correo_institucional.
     * Devuelve null cuando la cuenta no tiene fila institucional: la
     * subida debe avisar en vez de reventar con una violación de FK.
     */
    public function idUsuarioActual(): ?int
    {
        $email = auth()->user()?->email;

        if ($email === null) {
            return null;
        }

        $id = Usuario::query()->where('correo_institucional', $email)->value('id_usuario');

        return $id === null ? null : (int) $id;
    }

    /**
     * Documentos del plan curricular aprobados: es el listado de la
     * pantalla Planes curriculares, igual para todos los perfiles y
     * ordenado por el año en que el plan entró en vigencia (el más
     * reciente primero). Los pendientes y los observados del revisor
     * viven en la cola de Revisar planes; los del director de COTECU,
     * en Mis planes.
     *
     * @return Collection<int, Registro>
     */
    public function planes(): Collection
    {
        return $this->queryPlanes()
            ->where('cotecu.planes_curriculares.estado', 'Validado')
            ->get();
    }

    /**
     * Documentos del plan curricular en cualquier estado: es el
     * listado de la pantalla Mis planes, a la que solo entra quien
     * sube planes (plan.upload). La vista los agrupa en aprobado,
     * pendiente y observado y de ahí sale también el
     * registro de lo que se subió año tras año.
     *
     * @return Collection<int, Registro>
     */
    public function misPlanes(): Collection
    {
        return $this->queryPlanes()->get();
    }

    /**
     * Cruzada de los documentos con su plan de estudios: código y
     * nombre del plan para la fila, ordenada por el año de aprobación
     * (el más reciente primero) y después por versión.
     */
    private function queryPlanes(): Builder
    {
        return Registro::query()
            ->join('core.plan_estudios', 'core.plan_estudios.id_plan', '=', 'cotecu.planes_curriculares.id_plan')
            ->select(
                'cotecu.planes_curriculares.*',
                'core.plan_estudios.nombre as plan_nombre',
                'core.plan_estudios.codigo as plan_codigo',
            )
            ->orderByDesc('core.plan_estudios.anio_aprobacion')
            ->orderByDesc('cotecu.planes_curriculares.version');
    }

    /**
     * Documentos oficiales visibles con la sesión iniciada: la lista
     * completa ordenada por `orden`, filtrada por el permiso propio de
     * cada documento. La pantalla la ve todo el que entra al módulo
     * (cotecu.view), pero cada fila se muestra solo a quien tiene su
     * permiso: hoy el director de escuela; habilitar otro perfil para
     * un documento es asignarle ese permiso en CotecuPermissionsSeeder.
     * Un permiso sin crear también da false, así que una fila no
     * sembrada jamás se escapa.
     *
     * @return Collection<int, DocumentoOficial>
     */
    public function documentosOficiales(): Collection
    {
        return DocumentoOficial::query()
            ->orderBy('orden')
            ->orderBy('titulo')
            ->get()
            ->filter(fn (DocumentoOficial $documento): bool => auth()->user()?->can($documento->permiso) ?? false)
            ->values();
    }

    /**
     * Catálogo de planes de estudios para el selector del formulario.
     *
     * @return Collection<int, PlanEstudios>
     */
    public function planesEstudio(): Collection
    {
        return PlanEstudios::query()
            ->orderBy('codigo')
            ->get();
    }

    /**
     * Registra un documento del plan curricular en estado Pendiente.
     *
     * El PDF viaja en el request: se guarda en disco privado en
     * cotecu/plan-curricular/ y su ruta completa queda en archivo_url.
     *
     * Regla de una revisión a la vez por plan: mientras exista otra
     * versión del mismo plan en estado Pendiente no se acepta una nueva,
     * para que la cola y la lista de cotejo no se amontonen. La excepción
     * vuelve al formulario con el aviso en el alert de errores.
     *
     * @param  array{codigo: string, nombre: string}  $plan
     */
    public function registrarPlanCurricular(int $idPlan, string $codigo, string $nombre, int $version, UploadedFile $archivo): Registro
    {
        $hayVersionEnRevision = Registro::query()
            ->where('id_plan', $idPlan)
            ->where('estado', 'Pendiente')
            ->exists();

        if ($hayVersionEnRevision) {
            throw ValidationException::withMessages([
                'id_plan' => 'Ya hay una versión de este plan en revisión; espera a que se cierre antes de subir otra.',
            ]);
        }

        $archivoUrl = $this->archivos->guardarPlan($archivo, $codigo, $version);

        return Registro::query()->create([
            'id_plan' => $idPlan,
            'nombre' => $nombre,
            'version' => $version,
            'archivo_url' => $archivoUrl,
            'estado' => 'Pendiente',
        ]);
    }

    /**
     * id_docente en core.docente de la cuenta en sesión.
     *
     * Sigue el puente institucional: seguridad.usuario → id_persona →
     * core.docente. Devuelve null cuando la cuenta no es docente: sus
     * secciones (y por tanto su selector) quedan vacías.
     */
    public function idDocenteActual(): ?int
    {
        $idUsuario = $this->idUsuarioActual();

        if ($idUsuario === null) {
            return null;
        }

        $idPersona = Usuario::query()->where('id_usuario', $idUsuario)->value('id_persona');

        if ($idPersona === null) {
            return null;
        }

        $idDocente = DB::table('core.docente')->where('id_persona', $idPersona)->value('id_docente');

        return $idDocente === null ? null : (int) $idDocente;
    }

    /**
     * Secciones asignadas a la cuenta en sesión en un periodo: son las
     * únicas que puede elegir al subir un sílabo, con los datos del
     * curso listos para el selector.
     *
     * @return Collection<int, Seccion>
     */
    public function seccionesDelProfesor(?int $idPeriodo): Collection
    {
        $idDocente = $this->idDocenteActual();

        if ($idDocente === null || $idPeriodo === null) {
            return new Collection();
        }

        return Seccion::query()
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 'core.seccion.id_curso_plan')
            ->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')
            ->where('core.seccion.id_docente_responsable', $idDocente)
            ->where('core.seccion.id_periodo', $idPeriodo)
            ->orderBy('c.codigo')
            ->select(
                'core.seccion.id_seccion',
                'core.seccion.id_curso_plan',
                'core.seccion.codigo as seccion_codigo',
                'cp.ciclo',
                'c.codigo as curso_codigo',
                'c.nombre as curso_nombre',
            )
            ->get();
    }

    /**
     * Sílabos de la cuenta en sesión en un periodo, con los datos del
     * curso y el ciclo para listarlos.
     *
     * @return Collection<int, Silabo>
     */
    public function misSilabos(?int $idPeriodo): Collection
    {
        $idUsuario = $this->idUsuarioActual();

        if ($idUsuario === null || $idPeriodo === null) {
            return new Collection();
        }

        return Silabo::query()
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 'cotecu.silabos.id_curso_plan')
            ->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')
            ->where('cotecu.silabos.id_profesor', $idUsuario)
            ->where('cotecu.silabos.id_periodo', $idPeriodo)
            ->orderBy('c.codigo')
            ->select(
                'cotecu.silabos.id',
                'cotecu.silabos.version',
                'cotecu.silabos.estado',
                'cotecu.silabos.archivo_url',
                'cp.ciclo',
                'c.codigo as curso_codigo',
                'c.nombre as curso_nombre',
            )
            ->get();
    }

    /**
     * Sílabos Validados de un semestre para el listado general (la
     * opción Sílabos del director y de la secretaría): solo los
     * aprobados, con los datos del curso y el ciclo para listarlos.
     *
     * El filtro de ciclo es opcional y depende del semestre elegido
     * (ver ciclosDePeriodo): un valor vacío no filtra y "especial"
     * selecciona los cursos de un ciclo abierto en el semestre que no
     * le corresponde.
     *
     * @return Collection<int, Silabo>
     */
    public function silabosValidados(?PeriodoAcademico $periodo, ?string $ciclo = null): Collection
    {
        if ($periodo === null) {
            return new Collection();
        }

        $query = Silabo::query()
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 'cotecu.silabos.id_curso_plan')
            ->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')
            ->where('cotecu.silabos.id_periodo', $periodo->id_periodo)
            ->where('cotecu.silabos.estado', 'Validado');

        if ($ciclo === 'especial') {
            // En -II (semestre par) lo especial es un ciclo impar y en
            // -I (impar) un ciclo par: la paridad que no corresponde.
            $paridad = $this->esSegundoSemestre((string) $periodo->codigo) ? 1 : 0;
            $query->whereRaw('cp.ciclo % 2 = ?', [$paridad]);
        } elseif ($ciclo !== null && $ciclo !== '') {
            $query->where('cp.ciclo', (int) $ciclo);
        }

        return $query
            ->orderBy('c.codigo')
            ->select(
                'cotecu.silabos.id',
                'cotecu.silabos.version',
                'cotecu.silabos.archivo_url',
                'cp.ciclo',
                'c.codigo as curso_codigo',
                'c.nombre as curso_nombre',
            )
            ->get();
    }

    /**
     * Opciones del filtro de ciclo de la pantalla Sílabos según el
     * semestre elegido: en un semestre -I se dictan los ciclos impares
     * (1, 3, 5, 7 y 9) y en -II los pares (2, 4, 6, 8 y 10);
     * "especial" queda siempre al final por si abren un curso de un
     * ciclo en el semestre que no le corresponde.
     *
     * @return array<string, string> valor del filtro => etiqueta
     */
    public function ciclosDePeriodo(?string $codigoPeriodo): array
    {
        $ciclos = $this->esSegundoSemestre((string) $codigoPeriodo)
            ? [2, 4, 6, 8, 10]
            : [1, 3, 5, 7, 9];

        // La opción vacía es el valor por defecto: muestra todos los
        // ciclos del semestre, como hasta ahora.
        $opciones = ['' => 'Todos los ciclos'];

        foreach ($ciclos as $ciclo) {
            $opciones[(string) $ciclo] = $this->etiquetaCiclo($ciclo).' Ciclo';
        }

        $opciones['especial'] = 'Especial';

        return $opciones;
    }

    /**
     * El código del periodo termina en -I (primer semestre) o en -II
     * (segundo semestre); cualquier otra forma se toma como -I.
     */
    private function esSegundoSemestre(string $codigoPeriodo): bool
    {
        return str_ends_with($codigoPeriodo, '-II');
    }

    /**
     * Ordinal corto del ciclo tal como se escribe en el plan:
     * 1er, 2do, 3er, 4to…
     */
    private function etiquetaCiclo(int $ciclo): string
    {
        return match ($ciclo) {
            1 => '1er',
            2 => '2do',
            3 => '3er',
            4 => '4to',
            5 => '5to',
            6 => '6to',
            7 => '7mo',
            8 => '8vo',
            9 => '9no',
            10 => '10mo',
            default => (string) $ciclo,
        };
    }

    /**
     * Registra un sílabo ya visado del profesor en estado Validado.
     *
     * El visado es un acto de la plataforma de la universidad: el
     * módulo solo archiva el documento, sin ciclo de revisión propio.
     * El PDF viaja en el request: se guarda en disco privado en
     * cotecu/silabos/<periodo>/ y su ruta completa queda en archivo_url.
     */
    public function registrarSilabo(int $idCursoPlan, int $idPeriodo, int $idProfesor, int $version, UploadedFile $archivo): Silabo
    {
        $cursoCodigo = DB::table('core.curso_plan')
            ->join('core.curso', 'core.curso.id_curso', '=', 'core.curso_plan.id_curso')
            ->where('core.curso_plan.id_curso_plan', $idCursoPlan)
            ->value('core.curso.codigo');

        $periodoCodigo = DB::table('core.periodo_academico')
            ->where('id_periodo', $idPeriodo)
            ->value('codigo');

        $archivoUrl = $this->archivos->guardarSilabo(
            $archivo,
            (string) $periodoCodigo,
            (string) $cursoCodigo,
            $version,
        );

        return Silabo::query()->create([
            'id_curso_plan' => $idCursoPlan,
            'id_periodo' => $idPeriodo,
            'id_profesor' => $idProfesor,
            'version' => $version,
            'archivo_url' => $archivoUrl,
            'estado' => 'Validado',
        ]);
    }

    /**
     * Cola de revisión de planes: los registros de revisión de los
     * planes curriculares en estado Pendiente, con los datos del
     * documento y del plan de estudios que muestra la pantalla
     * Revisar planes.
     *
     * Backfill idempotente ("si es que no hay"): cada plan Pendiente
     * sin fila en cotecu.revisiones_plan_curricular recibe una con la
     * lista de cotejo activa, el revisor = cuenta en sesión y
     * estado_final 'Pendiente'. Reabrir la pantalla no duplica
     * registros: solo se inserta si el plan todavía no tiene.
     *
     * Los planes Validado/Observado ya fueron revisados: no aparecen.
     *
     * @return Collection<int, RevisionPlan>
     */
    public function colaRevisionPlanes(): Collection
    {
        $idRevisor = $this->idUsuarioActual();
        $idLista = DB::table('cotecu.listas_cotejo')
            ->where('estado', 'Activo')
            ->orderByDesc('id')
            ->value('id');

        if ($idRevisor !== null && $idLista !== null) {
            $pendientes = DB::table('cotecu.planes_curriculares')
                ->where('estado', 'Pendiente')
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('cotecu.revisiones_plan_curricular')
                        ->whereColumn('cotecu.revisiones_plan_curricular.plan_curricular_id', 'cotecu.planes_curriculares.id');
                })
                ->pluck('id');

            foreach ($pendientes as $idPlan) {
                DB::table('cotecu.revisiones_plan_curricular')->insert([
                    'plan_curricular_id' => $idPlan,
                    'lista_cotejo_id' => $idLista,
                    'id_revisor' => $idRevisor,
                    'estado_final' => 'Pendiente',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return $this->revisionesPlanesQuery()
            ->where('d.estado', 'Pendiente')
            ->orderByDesc('d.version')
            ->get();
    }

    /**
     * Detalle de una revisión de plan para su pantalla de marcado: la
     * misma cruzada de la cola, renglón único. A diferencia de la cola
     * no filtra por estado, para que una revisión ya cerrada pueda
     * reabrirse en solo lectura.
     */
    public function detalleRevisionPlan(int $idRevision): ?RevisionPlan
    {
        return $this->revisionesPlanesQuery()
            ->where('cotecu.revisiones_plan_curricular.id', $idRevision)
            ->first();
    }

    /**
     * Cruzada de la cola de planes: registro ⋈ documento del plan ⋈
     * plan de estudios con los datos que muestran las pantallas de
     * revisión.
     *
     * @return Builder<RevisionPlan>
     */
    private function revisionesPlanesQuery(): Builder
    {
        return RevisionPlan::query()
            ->join('cotecu.planes_curriculares as d', 'd.id', '=', 'cotecu.revisiones_plan_curricular.plan_curricular_id')
            ->join('core.plan_estudios as pe', 'pe.id_plan', '=', 'd.id_plan')
            ->select(
                'cotecu.revisiones_plan_curricular.id',
                'cotecu.revisiones_plan_curricular.plan_curricular_id',
                'cotecu.revisiones_plan_curricular.estado_final',
                'cotecu.revisiones_plan_curricular.lista_cotejo_id',
                'd.nombre',
                'd.version',
                'd.archivo_url',
                'pe.nombre as plan_nombre',
                'pe.codigo as plan_codigo',
                'pe.anio_aprobacion as plan_anio',
            );
    }

    /**
     * Ítems de la lista de cotejo de una revisión de plan, en orden de
     * marcado.
     *
     * @return SupportCollection<int, object>
     */
    public function itemsDeRevisionPlan(RevisionPlan $revision): SupportCollection
    {
        return DB::table('cotecu.lista_cotejo_items')
            ->where('lista_cotejo_id', $revision->lista_cotejo_id)
            ->orderBy('orden')
            ->get();
    }

    /**
     * Marcado ya guardado de una revisión de plan, indexado por ítem:
     * es lo que se pinta al reabrir una revisión cerrada (solo
     * lectura).
     *
     * @return SupportCollection<int, object>
     */
    public function resultadosDeRevisionPlan(int $idRevision): SupportCollection
    {
        return DB::table('cotecu.resultados_items')
            ->where('revision_id', $idRevision)
            ->get()
            ->keyBy('item_id');
    }

    /**
     * Cierra la revisión de un plan: guarda el marcado de cada ítem en
     * cotecu.resultados_items y decide el estado final — todos cumplen
     * → Validado; al menos uno sin marcar → Observado — aplicándolo
     * también al plan curricular para que salga de la cola.
     *
     * Regla del cierre: un ítem marcado (cumple) nunca guarda
     * observación (se limpia); un ítem sin marcar conserva la suya.
     *
     * @param  SupportCollection<int, object>  $items
     * @param  array<int, array{cumple: bool, observacion: string|null}>  $marcas
     */
    public function cerrarRevisionPlan(RevisionPlan $revision, SupportCollection $items, array $marcas): string
    {
        $todosCumplen = true;

        foreach ($items as $item) {
            if (! ($marcas[(int) $item->id]['cumple'] ?? false)) {
                $todosCumplen = false;
            }
        }

        $estadoFinal = $todosCumplen ? 'Validado' : 'Observado';

        DB::transaction(function () use ($revision, $items, $marcas, $estadoFinal) {
            foreach ($items as $item) {
                $marca = $marcas[(int) $item->id] ?? ['cumple' => false, 'observacion' => null];
                $cumple = $marca['cumple'];
                $observacion = $cumple ? null : $marca['observacion'];

                $actualizado = DB::table('cotecu.resultados_items')
                    ->where('revision_id', $revision->id)
                    ->where('item_id', $item->id)
                    ->update([
                        'cumple' => $cumple,
                        'observacion_item' => $observacion,
                        'updated_at' => now(),
                    ]);

                if ($actualizado === 0) {
                    DB::table('cotecu.resultados_items')->insert([
                        'revision_id' => $revision->id,
                        'item_id' => $item->id,
                        'cumple' => $cumple,
                        'observacion_item' => $observacion,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $revision->update(['estado_final' => $estadoFinal]);
            Registro::query()->whereKey($revision->plan_curricular_id)->update(['estado' => $estadoFinal]);
        });

        return $estadoFinal;
    }
}
