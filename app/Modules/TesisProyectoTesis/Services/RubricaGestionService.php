<?php

namespace App\Modules\TesisProyectoTesis\Services;

use App\Modules\TesisProyectoTesis\Models\AsesorProyecto;
use App\Modules\TesisProyectoTesis\Models\CriterioRubrica;
use App\Modules\TesisProyectoTesis\Models\DetalleEvaluacion;
use App\Modules\TesisProyectoTesis\Models\JuradoProyecto;
use App\Modules\TesisProyectoTesis\Models\Revision;
use App\Modules\TesisProyectoTesis\Models\Rubrica;
use App\Modules\TesisProyectoTesis\Support\Estados;
use App\Modules\TesisProyectoTesis\Support\Identidad;
use App\Modules\TesisProyectoTesis\Support\Parametros;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Gestión de la rúbrica por versiones (Director de Escuela).
 *
 * - «Crear borrador» copia los criterios activos de la vigente en una versión nueva (estado Borrador).
 * - En el borrador se agregan, editan, reordenan, quitan (Inactivo, nunca se borran) y restauran criterios.
 * - «Publicar» deja el borrador como vigente y la anterior como historial; las revisiones registradas
 *   siguen ligadas a su versión y las verificaciones en curso se completan con la versión con la que empezaron.
 */
final class RubricaGestionService
{
    public function __construct(
        private readonly RubricaService $rubricas,
        private readonly IdentidadService $identidad,
        private readonly NotificacionService $notificaciones,
    ) {}

    public function borrador(): ?Rubrica
    {
        return Rubrica::query()->where('estado', Rubrica::BORRADOR)->first();
    }

    /**
     * Versiones publicadas, de la más reciente a la más antigua, con quién la publicó y cuántas revisiones la usan.
     *
     * @return Collection<int, Rubrica>
     */
    public function historial(): Collection
    {
        $usos = Revision::query()->whereNotNull('id_rubrica')->groupBy('id_rubrica')
            ->selectRaw('id_rubrica, count(*) as n')->pluck('n', 'id_rubrica');

        return Rubrica::query()->where('estado', '<>', Rubrica::BORRADOR)->orderByDesc('version')->get()
            ->each(fn (Rubrica $r) => $r
                ->setAttribute('publicada_por_nombre', $r->publicada_por ? $this->identidad->nombreUsuario((int) $r->publicada_por) : 'Carga inicial del sistema')
                ->setAttribute('revisiones', (int) ($usos[$r->id_rubrica] ?? 0))
                ->setAttribute('conteo', $this->conteo($r)));
    }

    /**
     * Criterios activos que aplican a cada etapa.
     *
     * @return array{Proyecto: int, Tesis: int, total: int}
     */
    public function conteo(Rubrica $rubrica): array
    {
        $activos = $this->activos($rubrica);

        return [
            Estados::ETAPA_PROYECTO => $activos->filter(fn (CriterioRubrica $c) => $c->aplicaA(Estados::ETAPA_PROYECTO))->count(),
            Estados::ETAPA_TESIS => $activos->filter(fn (CriterioRubrica $c) => $c->aplicaA(Estados::ETAPA_TESIS))->count(),
            'total' => $activos->count(),
        ];
    }

    /** @return Collection<int, CriterioRubrica> */
    public function activos(Rubrica $rubrica): Collection
    {
        return CriterioRubrica::query()->where('id_rubrica', $rubrica->id_rubrica)->where('estado', CriterioRubrica::ACTIVO)->orderBy('orden')->get();
    }

    /** @return Collection<int, CriterioRubrica> */
    public function quitados(Rubrica $rubrica): Collection
    {
        return CriterioRubrica::query()->where('id_rubrica', $rubrica->id_rubrica)->where('estado', CriterioRubrica::INACTIVO)->orderBy('orden')->get();
    }

    /** Secciones usadas en las versiones de la rúbrica (para sugerirlas al escribir). */
    public function secciones(): array
    {
        return CriterioRubrica::query()->where('estado', CriterioRubrica::ACTIVO)->distinct()->orderBy('seccion')->pluck('seccion')
            ->filter(fn ($s) => trim((string) $s) !== '')->values()->all();
    }

    // ----- Borrador -----

    public function crearBorrador(Identidad $director): Rubrica
    {
        return DB::transaction(function () use ($director) {
            $vigente = Rubrica::query()->whereKey($this->rubricas->vigente()->id_rubrica)->lockForUpdate()->firstOrFail();

            if ($this->borrador() !== null) {
                throw ValidationException::withMessages(['borrador' => 'Ya hay un borrador en edición. Continúalo o descártalo antes de crear otro.']);
            }

            $borrador = Rubrica::create([
                'nombre' => $vigente->nombre,
                'etapa' => $vigente->etapa,
                'version' => (int) Rubrica::query()->where('nombre', $vigente->nombre)->max('version') + 1,
                'estado' => Rubrica::BORRADOR,
                'creada_en' => Carbon::now(),
                'creada_por' => $director->idUsuario,
            ])->refresh();

            foreach ($this->activos($vigente)->values() as $i => $c) {
                CriterioRubrica::create([
                    'id_rubrica' => $borrador->id_rubrica,
                    'orden' => $i + 1,
                    'seccion' => $c->seccion,
                    'descripcion' => $c->descripcion,
                    'aplica_a' => $c->aplica_a,
                    'permite_no_aplica' => $c->permite_no_aplica,
                    'estado' => CriterioRubrica::ACTIVO,
                    'puntaje_maximo' => null,
                ]);
            }

            return $borrador;
        });
    }

    /** @param  array{seccion: string, descripcion: string, aplica_a: string, permite_no_aplica?: bool}  $datos */
    public function agregar(Rubrica $borrador, array $datos): CriterioRubrica
    {
        return $this->enBorrador($borrador, function (Rubrica $b) use ($datos) {
            if ($this->activos($b)->count() >= Parametros::RUBRICA_CRITERIOS_MAXIMOS) {
                throw ValidationException::withMessages(['descripcion' => 'La rúbrica admite como máximo '.Parametros::RUBRICA_CRITERIOS_MAXIMOS.' criterios activos.']);
            }
            $this->exigirDescripcionUnica($b, $datos['descripcion']);

            $this->desplazar($b);
            $criterio = CriterioRubrica::create([
                'id_rubrica' => $b->id_rubrica,
                'orden' => 30000,
                ...$this->limpios($datos),
                'estado' => CriterioRubrica::ACTIVO,
                'puntaje_maximo' => null,
            ]);
            $this->renumerar($b, false);

            return $criterio->refresh();
        });
    }

    /** @param  array{seccion: string, descripcion: string, aplica_a: string, permite_no_aplica?: bool}  $datos */
    public function actualizar(CriterioRubrica $criterio, array $datos): CriterioRubrica
    {
        return $this->enBorrador($criterio->rubrica, function (Rubrica $b) use ($criterio, $datos) {
            $c = $this->delBorrador($b, $criterio);
            if ($c->activo()) {
                $this->exigirDescripcionUnica($b, $datos['descripcion'], $c->id_criterio);
            }
            $c->update($this->limpios($datos));

            return $c;
        });
    }

    /** Sube o baja un criterio activo un lugar (intercambia el orden con su vecino). */
    public function mover(CriterioRubrica $criterio, string $direccion): void
    {
        $this->enBorrador($criterio->rubrica, function (Rubrica $b) use ($criterio, $direccion) {
            $c = $this->delBorrador($b, $criterio);
            $lista = $this->activos($b)->values();
            $i = $lista->search(fn (CriterioRubrica $x) => $x->id_criterio === $c->id_criterio);
            $j = $direccion === 'subir' ? $i - 1 : $i + 1;
            if ($i === false || $j < 0 || $j >= $lista->count()) {
                return;
            }

            $ids = $lista->pluck('id_criterio')->all();
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            $this->aplicarOrden($b, $ids);
        });
    }

    /** «Quitar»: lo excluye de la versión nueva (queda Inactivo; no se borra). */
    public function quitar(CriterioRubrica $criterio): void
    {
        $this->enBorrador($criterio->rubrica, function (Rubrica $b) use ($criterio) {
            $this->delBorrador($b, $criterio)->update(['estado' => CriterioRubrica::INACTIVO]);
            $this->renumerar($b);
        });
    }

    public function restaurar(CriterioRubrica $criterio): void
    {
        $this->enBorrador($criterio->rubrica, function (Rubrica $b) use ($criterio) {
            $c = $this->delBorrador($b, $criterio);
            if ($c->activo()) {
                return;
            }
            if ($this->activos($b)->count() >= Parametros::RUBRICA_CRITERIOS_MAXIMOS) {
                throw ValidationException::withMessages(['criterio' => 'La rúbrica admite como máximo '.Parametros::RUBRICA_CRITERIOS_MAXIMOS.' criterios activos.']);
            }
            $this->exigirDescripcionUnica($b, $c->descripcion, $c->id_criterio);

            // Vuelve al final de los criterios activos.
            $ids = $this->activos($b)->pluck('id_criterio')->push($c->id_criterio)->all();
            $c->update(['estado' => CriterioRubrica::ACTIVO]);
            $this->aplicarOrden($b, $ids);
        });
    }

    /** Descarta el borrador. Sus criterios son copias que ninguna revisión usó (se comprueba igual). */
    public function descartar(Rubrica $borrador): void
    {
        $this->enBorrador($borrador, function (Rubrica $b) {
            $usados = DetalleEvaluacion::query()
                ->whereIn('id_criterio', CriterioRubrica::query()->where('id_rubrica', $b->id_rubrica)->select('id_criterio'))->exists()
                || Revision::query()->where('id_rubrica', $b->id_rubrica)->exists();
            if ($usados) {
                throw ValidationException::withMessages(['borrador' => 'Este borrador tiene revisiones registradas y no se puede descartar.']);
            }

            $b->delete(); // criterios en cascada
        });
    }

    // ----- Publicación -----

    /**
     * Qué impide publicar el borrador (vacío si se puede publicar).
     *
     * @return list<string>
     */
    public function erroresPublicacion(Rubrica $borrador): array
    {
        $errores = [];
        $activos = $this->activos($borrador);
        $conteo = $this->conteo($borrador);

        if ($conteo[Estados::ETAPA_PROYECTO] === 0) {
            $errores[] = 'Debe haber al menos un criterio que aplique a Proyecto (o a ambas etapas).';
        }
        if ($conteo[Estados::ETAPA_TESIS] === 0) {
            $errores[] = 'Debe haber al menos un criterio que aplique a Tesis (o a ambas etapas).';
        }
        foreach ($activos as $c) {
            if (trim((string) $c->descripcion) === '') {
                $errores[] = "El criterio {$c->orden} no tiene descripción.";
            }
            if (trim((string) $c->seccion) === '') {
                $errores[] = "El criterio {$c->orden} no tiene sección.";
            }
        }
        $repetidas = $activos->groupBy(fn (CriterioRubrica $c) => $this->normalizar($c->descripcion))->filter(fn ($g) => $g->count() > 1);
        foreach ($repetidas as $grupo) {
            $errores[] = 'Los criterios '.$grupo->pluck('orden')->implode(', ').' tienen la misma descripción.';
        }

        return $errores;
    }

    public function publicar(Rubrica $borrador, Identidad $director, ?string $nota = null): Rubrica
    {
        return $this->enBorrador($borrador, function (Rubrica $b) use ($director, $nota) {
            $errores = $this->erroresPublicacion($b);
            if ($errores !== []) {
                throw ValidationException::withMessages(['publicar' => $errores]);
            }

            $anterior = Rubrica::query()->where('estado', Rubrica::VIGENTE)->lockForUpdate()->first();
            $anterior?->update(['estado' => Rubrica::HISTORICA]);

            $this->renumerar($b);
            $ahora = Carbon::now();
            $b->update([
                'estado' => Rubrica::VIGENTE,
                'publicada_en' => $ahora,
                'publicada_por' => $director->idUsuario,
                'nota_publicacion' => ($nota = trim((string) $nota)) === '' ? null : $nota,
            ]);

            $conteo = $this->conteo($b);
            $docentes = AsesorProyecto::query()->where('estado', 'Activo')->pluck('id_docente')
                ->merge(JuradoProyecto::query()->where('estado', 'Activo')->pluck('id_docente'))
                ->map(fn ($v) => (int) $v)->unique()->values()->all();

            $this->notificaciones->notificar(
                $this->identidad->usuariosDeDocentes($docentes),
                'rubrica.publicada',
                "Nueva rúbrica vigente · versión {$b->version}",
                "La Dirección publicó la versión {$b->version} de la rúbrica ({$conteo['Proyecto']} criterios para Proyecto y {$conteo['Tesis']} para Tesis). "
                    .'Las verificaciones nuevas la usan; las que ya empezaste se completan con su versión.'
                    .($b->nota_publicacion ? " Cambios: {$b->nota_publicacion}" : ''),
            );

            return $b;
        });
    }

    // ----- Apoyo -----

    /**
     * Ejecuta una operación sobre el borrador con su fila bloqueada; falla si ya no es borrador.
     *
     * @template T
     *
     * @param  callable(Rubrica): T  $operacion
     * @return T
     */
    private function enBorrador(?Rubrica $rubrica, callable $operacion): mixed
    {
        return DB::transaction(function () use ($rubrica, $operacion) {
            $b = $rubrica ? Rubrica::query()->whereKey($rubrica->id_rubrica)->lockForUpdate()->first() : null;
            if ($b === null || ! $b->esBorrador()) {
                throw ValidationException::withMessages(['borrador' => 'Esta versión ya no es un borrador (se publicó o se descartó). Recarga la página.']);
            }

            return $operacion($b);
        });
    }

    private function delBorrador(Rubrica $b, CriterioRubrica $criterio): CriterioRubrica
    {
        $c = CriterioRubrica::query()->whereKey($criterio->id_criterio)->where('id_rubrica', $b->id_rubrica)->lockForUpdate()->first();
        abort_if($c === null, 404);

        return $c;
    }

    private function exigirDescripcionUnica(Rubrica $b, string $descripcion, ?int $excepto = null): void
    {
        $clave = $this->normalizar($descripcion);
        $repetido = $this->activos($b)->first(fn (CriterioRubrica $c) => $c->id_criterio !== $excepto && $this->normalizar($c->descripcion) === $clave);

        if ($repetido !== null) {
            throw ValidationException::withMessages(['descripcion' => "Ya existe un criterio con esa descripción (criterio {$repetido->orden})."]);
        }
    }

    private function normalizar(?string $texto): string
    {
        return mb_strtolower((string) preg_replace('/\s+/u', ' ', trim((string) $texto)));
    }

    /** @return array{seccion: string, descripcion: string, aplica_a: string, permite_no_aplica: bool} */
    private function limpios(array $datos): array
    {
        return [
            'seccion' => (string) preg_replace('/\s+/u', ' ', trim((string) $datos['seccion'])),
            'descripcion' => (string) preg_replace('/\s+/u', ' ', trim((string) $datos['descripcion'])),
            'aplica_a' => $datos['aplica_a'],
            'permite_no_aplica' => (bool) ($datos['permite_no_aplica'] ?? false),
        ];
    }

    /** Lleva todos los órdenes del borrador a un rango alto libre (por la restricción única id_rubrica + orden). */
    private function desplazar(Rubrica $b): void
    {
        CriterioRubrica::query()->where('id_rubrica', $b->id_rubrica)->update(['orden' => DB::raw('orden + 1000')]);
    }

    /** Numera 1..n: primero los activos (en su orden actual), luego los quitados. */
    private function renumerar(Rubrica $b, bool $desplazar = true): void
    {
        $ids = CriterioRubrica::query()->where('id_rubrica', $b->id_rubrica)
            ->orderByRaw("CASE WHEN estado = 'Activo' THEN 0 ELSE 1 END")->orderBy('orden')->pluck('id_criterio')->all();

        $this->asignar($b, $ids, $desplazar);
    }

    /** @param  list<int>  $idsActivos  nuevo orden de los activos; los quitados van después */
    private function aplicarOrden(Rubrica $b, array $idsActivos): void
    {
        $quitados = CriterioRubrica::query()->where('id_rubrica', $b->id_rubrica)->where('estado', CriterioRubrica::INACTIVO)
            ->whereNotIn('id_criterio', $idsActivos)->orderBy('orden')->pluck('id_criterio')->all();

        $this->asignar($b, [...$idsActivos, ...$quitados], true);
    }

    /** @param  list<int>  $ids */
    private function asignar(Rubrica $b, array $ids, bool $desplazar): void
    {
        if ($desplazar) {
            $this->desplazar($b);
        }
        foreach (array_values($ids) as $i => $id) {
            CriterioRubrica::query()->whereKey($id)->update(['orden' => $i + 1]);
        }
    }
}
