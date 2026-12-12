<?php

namespace App\Modules\TesisProyectoTesis\Services;

use App\Modules\TesisProyectoTesis\Models\CriterioRubrica;
use App\Modules\TesisProyectoTesis\Models\DetalleEvaluacion;
use App\Modules\TesisProyectoTesis\Models\Entrega;
use App\Modules\TesisProyectoTesis\Models\Observacion;
use App\Modules\TesisProyectoTesis\Models\Proyecto;
use App\Modules\TesisProyectoTesis\Models\Revision;
use App\Modules\TesisProyectoTesis\Models\Rubrica;
use App\Modules\TesisProyectoTesis\Support\Estados;
use App\Modules\TesisProyectoTesis\Support\Identidad;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Verificación con la rúbrica única (cumple / no cumple), usada por el asesor y por cada jurado.
 */
final class RubricaService
{
    public function __construct(
        private readonly IdentidadService $identidad,
        private readonly NotificacionService $notificaciones,
    ) {}

    /** Estados en los que un proyecto puede tener una verificación con rúbrica a medio camino en su etapa. */
    public const ESTADOS_EN_VERIFICACION = [Estados::EN_DESARROLLO, Estados::EN_TESIS, Estados::VERIFICADO_ASESOR, Estados::EN_REVISION_JURADO];

    /** Tipos de revisión que usan la rúbrica. */
    public const TIPOS_CON_RUBRICA = ['Verificacion', 'Intermedia'];

    public function vigente(): Rubrica
    {
        $rubrica = Rubrica::query()->where('estado', Rubrica::VIGENTE)->orderByDesc('version')->first();

        if ($rubrica === null) {
            throw ValidationException::withMessages(['marcas' => 'No hay una rúbrica vigente. Comunícate con la Dirección de Escuela.']);
        }

        return $rubrica;
    }

    /**
     * Versión con la que se verifica la etapa actual del proyecto: la de su primera verificación con rúbrica en
     * esa etapa (asesor o jurado). Si la etapa aún no empezó a verificarse, la vigente. Así una verificación en
     * curso se completa con la versión con la que empezó, aunque el Director publique otra mientras tanto.
     */
    public function rubricaDe(Proyecto $proyecto): Rubrica
    {
        $id = $this->primeraVerificacion($proyecto)->value('tesis.revision.id_rubrica');
        $rubrica = $id !== null ? Rubrica::query()->find($id) : null;

        return $rubrica !== null && ! $rubrica->esBorrador() ? $rubrica : $this->vigente();
    }

    /** Consulta de la primera revisión con rúbrica de la etapa actual del proyecto. */
    private function primeraVerificacion(Proyecto $proyecto): \Illuminate\Database\Eloquent\Builder
    {
        return Revision::query()
            ->join('tesis.entrega as e', 'e.id_entrega', '=', 'tesis.revision.id_entrega')
            ->where('e.id_proyecto', $proyecto->id_proyecto)
            ->where('e.etapa', $proyecto->etapa)
            ->whereIn('tesis.revision.tipo', self::TIPOS_CON_RUBRICA)
            ->whereNotNull('tesis.revision.id_rubrica')
            ->orderBy('tesis.revision.revisado_en')
            ->orderBy('tesis.revision.id_revision');
    }

    /**
     * Criterios activos de una versión (por defecto, la vigente) que aplican a la etapa, indexados por orden.
     *
     * @return Collection<int, CriterioRubrica>
     */
    public function criterios(string $etapa, ?Rubrica $rubrica = null): Collection
    {
        return CriterioRubrica::query()
            ->where('id_rubrica', ($rubrica ?? $this->vigente())->id_rubrica)
            ->where('estado', CriterioRubrica::ACTIVO)
            ->whereIn('aplica_a', ['Ambas', $etapa])
            ->orderBy('orden')
            ->get(['id_criterio', 'orden', 'seccion', 'descripcion', 'aplica_a', 'permite_no_aplica'])
            ->keyBy('orden');
    }

    /** @return Collection<int, CriterioRubrica> criterios con los que se verifica la etapa actual del proyecto */
    public function criteriosDe(Proyecto $proyecto): Collection
    {
        return $this->criterios($proyecto->etapa, $this->rubricaDe($proyecto));
    }

    /**
     * Proyectos con una verificación en curso (empezada en su etapa y aún sin cerrar) y la versión que usan.
     *
     * @return Collection<int, object{codigo: string, etapa: string, version: int}>
     */
    public function verificacionesEnCurso(): Collection
    {
        return Proyecto::query()
            ->whereIn('estado', self::ESTADOS_EN_VERIFICACION)
            ->orderBy('codigo')
            ->get(['id_proyecto', 'codigo', 'etapa', 'estado'])
            ->map(function (Proyecto $p) {
                $version = $this->primeraVerificacion($p)
                    ->join('tesis.rubrica as r', 'r.id_rubrica', '=', 'tesis.revision.id_rubrica')
                    ->value('r.version');

                return $version === null ? null : (object) ['codigo' => $p->codigo, 'etapa' => $p->etapa, 'version' => (int) $version];
            })
            ->filter()
            ->values();
    }

    /**
     * Versión del documento que se verifica: la última de la etapa marcada como final o culminada.
     */
    public function entregaObjetivo(Proyecto $proyecto): ?Entrega
    {
        return Entrega::query()
            ->where('id_proyecto', $proyecto->id_proyecto)
            ->where('etapa', $proyecto->etapa)
            ->where(fn ($q) => $q->where('tipo', 'Final')->orWhere('estado', 'Culminada'))
            ->orderByDesc('version')
            ->first();
    }

    public function revisionDe(Entrega $entrega, int $idDocente, string $tipo): ?Revision
    {
        return Revision::query()->where('id_entrega', $entrega->id_entrega)->where('id_docente', $idDocente)->where('tipo', $tipo)
            ->with(['detalles.criterio', 'observaciones', 'rubrica'])->first();
    }

    /** Última verificación (con rúbrica) de un docente en la etapa actual del proyecto. */
    public function ultimaVerificacion(Proyecto $proyecto, int $idDocente, string $tipo = 'Verificacion'): ?Revision
    {
        return Revision::query()
            ->join('tesis.entrega as e', 'e.id_entrega', '=', 'tesis.revision.id_entrega')
            ->where('e.id_proyecto', $proyecto->id_proyecto)
            ->where('e.etapa', $proyecto->etapa)
            ->where('tesis.revision.id_docente', $idDocente)
            ->where('tesis.revision.tipo', $tipo)
            ->orderByDesc('tesis.revision.revisado_en')
            ->orderByDesc('tesis.revision.id_revision')
            ->select('tesis.revision.*', 'e.version as version_entrega')
            ->first();
    }

    /**
     * Verificación del asesor (actividades 10 y 23): solo en desarrollo y sobre la versión final vigente.
     *
     * @param  array{marcas: array, obs?: array, accion: string, comentario?: ?string, rubrica?: ?string}  $datos
     */
    public function verificarComoAsesor(Proyecto $proyecto, Identidad $asesor, array $datos): Revision
    {
        if (! in_array($proyecto->estado, Estados::DESARROLLO, true)) {
            throw ValidationException::withMessages(['marcas' => 'El proyecto no está en desarrollo con el asesor.']);
        }
        $entrega = $this->entregaObjetivo($proyecto);
        if ($entrega === null) {
            throw ValidationException::withMessages(['marcas' => 'Aún no hay una versión final o culminada para verificar.']);
        }

        return $this->verificar($proyecto, $entrega, $asesor, 'Asesor', 'Verificacion', $datos['marcas'], $datos['obs'] ?? [],
            $datos['accion'] === 'conformidad', $datos['comentario'] ?? null, $datos['rubrica'] ?? null);
    }

    /**
     * @param  array<int|string, string>  $marcas  orden => cumple | no_cumple | no_aplica
     * @param  array<int|string, ?string>  $obs  orden => observación
     * @param  ?string  $rubricaFormulario  uuid de la versión con la que se armó el formulario (si cambió, se pide recargar)
     */
    public function verificar(Proyecto $proyecto, Entrega $entrega, Identidad $docente, string $rol, string $tipo, array $marcas, array $obs, bool $conformidad, ?string $comentario = null, ?string $rubricaFormulario = null): Revision
    {
        $referencial = $tipo === 'Intermedia';
        $rubrica = $this->rubricaDe($proyecto);
        if ($rubricaFormulario !== null && $rubricaFormulario !== $rubrica->uuid) {
            throw ValidationException::withMessages(['marcas' => "La Dirección publicó la versión {$rubrica->version} de la rúbrica mientras verificabas. Recarga la página: tus marcas no se guardaron."]);
        }
        $criterios = $this->criterios($proyecto->etapa, $rubrica);

        $errores = [];
        foreach ($criterios as $orden => $c) {
            $marca = $marcas[$orden] ?? null;
            if (! in_array($marca, ['cumple', 'no_cumple', 'no_aplica'], true)) {
                $errores["marcas.$orden"] = "Marca el criterio $orden.";
            } elseif ($marca === 'no_aplica' && ! $c->permite_no_aplica) {
                $errores["marcas.$orden"] = "El criterio $orden no admite «no aplica».";
            } elseif ($marca === 'no_cumple' && trim((string) ($obs[$orden] ?? '')) === '') {
                $errores["obs.$orden"] = "El criterio $orden está en «no cumple»: registra su observación.";
            }
        }
        foreach (array_keys($marcas) as $orden) {
            if (! $criterios->has((int) $orden)) {
                $errores['marcas'] = 'Hay criterios que no aplican a esta etapa.';
            }
        }
        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }

        $cumpleTodo = $criterios->keys()->every(fn ($o) => $marcas[$o] !== 'no_cumple');

        if ($conformidad && ! $cumpleTodo) {
            throw ValidationException::withMessages(['conformidad' => 'Solo puedes dar conformidad con todos los criterios en «cumple».']);
        }
        if ($referencial) {
            $conformidad = false;
        }

        return DB::transaction(function () use ($proyecto, $entrega, $docente, $rol, $tipo, $marcas, $obs, $conformidad, $comentario, $rubrica, $criterios, $cumpleTodo, $referencial) {
            $e = Entrega::query()->whereKey($entrega->id_entrega)->lockForUpdate()->firstOrFail();

            if ($e->id_proyecto !== $proyecto->id_proyecto) {
                abort(404);
            }
            if ($this->revisionDe($e, (int) $docente->idDocente, $tipo) !== null) {
                throw ValidationException::withMessages(['marcas' => "Ya registraste tu verificación de la versión v{$e->version}. Espera la nueva versión del estudiante."]);
            }

            $revision = Revision::create([
                'id_entrega' => $e->id_entrega,
                'id_docente' => $docente->idDocente,
                'id_rubrica' => $rubrica->id_rubrica,
                'tipo' => $tipo,
                'rol_revisor' => $rol,
                'dictamen' => $referencial ? 'Referencial' : ($conformidad ? 'Conforme' : 'Observado'),
                'comentario' => $comentario,
                'cumple_todo' => $cumpleTodo,
                'conforme' => $conformidad,
                'referencial' => $referencial,
                'revisado_en' => Carbon::now(),
            ])->refresh();

            foreach ($criterios as $orden => $c) {
                DetalleEvaluacion::create([
                    'id_revision' => $revision->id_revision,
                    'id_criterio' => $c->id_criterio,
                    'cumple' => $marcas[$orden] !== 'no_cumple',
                    'no_aplica' => $marcas[$orden] === 'no_aplica',
                ]);

                $texto = trim((string) ($obs[$orden] ?? ''));
                if ($marcas[$orden] === 'no_cumple' || ($marcas[$orden] === 'no_aplica' && $texto !== '')) {
                    Observacion::create([
                        'id_revision' => $revision->id_revision,
                        'id_criterio' => $c->id_criterio,
                        'seccion_documento' => $c->seccion,
                        'descripcion' => $marcas[$orden] === 'no_aplica' ? 'No aplica: '.$texto : $texto,
                        'estado' => $marcas[$orden] === 'no_aplica' ? 'Levantada' : 'Pendiente',
                    ]);
                }
            }

            if ($rol === 'Asesor' && ! $cumpleTodo) {
                $e->update(['estado' => 'Observada']);
            } elseif ($rol === 'Asesor' && $conformidad && $e->estado === 'Pendiente') {
                $e->update(['estado' => 'Culminada']);
            }

            $quien = $rol === 'Asesor' ? 'Tu asesor' : 'Un miembro del jurado';
            $mensaje = $referencial
                ? 'Revisión intermedia del jurado (referencial, no bloquea tu avance).'
                : ($conformidad ? 'Todos los criterios cumplen: conformidad registrada.' : 'Hay criterios en «no cumple». Revisa tus observaciones.');

            $this->notificaciones->notificar(
                $this->identidad->usuariosDeEstudiantes($proyecto->integrantesActivos()->pluck('id_estudiante')->all()),
                'rubrica.verificada', "{$quien} verificó la versión v{$e->version} con la rúbrica", $mensaje, $proyecto,
            );

            return $revision;
        });
    }

    /**
     * Resumen de la verificación: cuántos cumplen y cuántos no.
     *
     * @return array{cumple: int, no_cumple: int, total: int}
     */
    public function resumen(?Revision $revision, int $total): array
    {
        if ($revision === null) {
            return ['cumple' => 0, 'no_cumple' => 0, 'total' => $total];
        }

        $detalles = $revision->relationLoaded('detalles') ? $revision->detalles : $revision->detalles()->get();

        return ['cumple' => $detalles->where('cumple', true)->count(), 'no_cumple' => $detalles->where('cumple', false)->count(), 'total' => $total];
    }
}
