<?php

namespace App\Modules\SeguimientoEstudiante\Services\Secretaria;

use App\Shared\Services\Integraciones\MatriculasParaRecepcion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class LotesSecretaria
{
    private const LOTES = 'seguimiento_estudiante.recepcion_lote';

    private const REVISIONES = 'seguimiento_estudiante.recepcion_revision';

    public function __construct(
        private readonly PrevalidarRecepcion $lector,
        private readonly ReferenciasRecepcion $referencias,
        private readonly AplicarNotasRecibidas $notas,
        private readonly MatriculasParaRecepcion $matriculas,
        private readonly ColaRecepcion $cola,
        private readonly SincronizacionFuentes $fuentes,
    ) {}

    public function ambitos(int $persona): Builder
    {
        return DB::table('seguimiento_estudiante.secretaria_ambito as ambito')
            ->join('core.escuela_profesional as escuela', 'escuela.id_escuela', '=', 'ambito.id_escuela')
            ->join('core.periodo_academico as periodo', 'periodo.id_periodo', '=', 'ambito.id_periodo')
            ->where('ambito.id_persona', $persona);
    }

    private function accesibles(int $persona): Builder
    {
        return DB::table(self::LOTES.' as lote')
            ->join('core.escuela_profesional as escuela', 'escuela.id_escuela', '=', 'lote.id_escuela')
            ->join('core.periodo_academico as periodo', 'periodo.id_periodo', '=', 'lote.id_periodo')
            ->whereNotIn('lote.tipo', ['matriculas_directo', 'continuidad'])
            ->whereExists(DB::table('seguimiento_estudiante.secretaria_ambito as ambito')
                ->where('ambito.id_persona', $persona)
                ->whereColumn('ambito.id_escuela', 'lote.id_escuela')
                ->whereColumn('ambito.id_periodo', 'lote.id_periodo'));
    }

    public function consultar(int $persona, ?int $id = null, ?int $version = null): array
    {
        $ambitos = $this->ambitos($persona)->orderBy('escuela.nombre')->orderByDesc('periodo.fecha_inicio')->get([
            'ambito.id_escuela', 'ambito.id_periodo', 'escuela.nombre as escuela', 'periodo.codigo as periodo',
        ]);
        $lotes = $this->accesibles($persona)->orderByDesc('lote.id_lote')->paginate(20, [
            'lote.id_lote', 'lote.tipo', 'lote.referencia', 'escuela.nombre as escuela', 'periodo.codigo as periodo',
        ]);

        $lote = null;
        $revision = null;
        $versiones = collect();
        $resultado = null;

        if ($id !== null) {
            $lote = $this->accesibles($persona)->where('lote.id_lote', $id)
                ->first(['lote.*', 'escuela.nombre as escuela', 'periodo.codigo as periodo']);
            throw_if($lote === null, ModelNotFoundException::class);
            $revisiones = DB::table(self::REVISIONES)->where('id_lote', $id);
            $versiones = (clone $revisiones)->orderByDesc('version')->paginate(20, ['version', 'fecha_corte'], 'historial');
            $revision = (clone $revisiones)->when($version !== null, fn (Builder $consulta) => $consulta->where('version', $version))
                ->orderByDesc('version')->first(['version', 'resultado', 'fecha_corte', 'confirmado_en', 'cancelado_en', 'aplicado_en', 'motivo_rectificacion']);
            throw_if($revision === null, ModelNotFoundException::class);

            $guardado = json_decode($revision->resultado, true, flags: JSON_THROW_ON_ERROR);
            $resultado = [
                'filas' => $guardado['filas'],
                'aceptadas' => count($guardado['registros']),
                'errores' => $guardado['errores'],
                'puedeConfirmar' => $revision->cancelado_en === null && $revision->confirmado_en === null && $guardado['errores'] === []
                    && $guardado['registros'] !== [] && (int) (clone $revisiones)->max('version') === (int) $revision->version,
            ];
            $resultado['tieneOriginal'] = (clone $revisiones)->where('version', $revision->version)->whereNotNull('original_base64')->exists();
            $resultado['notas'] = collect($guardado['registros'])->filter(fn ($fila) => isset($fila['conciliacion']));
            $resultado['matriculas'] = collect($guardado['registros'])->filter(fn ($fila) => isset($fila['conciliacion_matricula']));
            $resultado['cola'] = $this->cola->estado($id, (int) $revision->version);
            unset($revision->resultado);
        }

        return compact('ambitos', 'lotes', 'lote', 'revision', 'versiones', 'resultado');
    }

    public function guardar(int $persona, int $cuenta, array $datos, string $bytes): array
    {
        return DB::transaction(function () use ($persona, $cuenta, $datos, $bytes): array {
            $escuela = (int) $datos['id_escuela'];
            $periodo = (int) $datos['id_periodo'];
            throw_if($this->ambitos($persona)->where('ambito.id_escuela', $escuela)
                ->where('ambito.id_periodo', $periodo)->sharedLock()->first(['ambito.id_persona']) === null, ModelNotFoundException::class);

            $clave = [
                'id_escuela' => $escuela,
                'id_periodo' => $periodo,
                'tipo' => $datos['tipo'],
                'referencia' => $datos['referencia'],
            ];
            DB::table(self::LOTES)->insertOrIgnore($clave);
            $lote = DB::table(self::LOTES)->where($clave)->lockForUpdate()->value('id_lote');
            $revisiones = DB::table(self::REVISIONES)->where('id_lote', $lote);
            $sha = hash('sha256', $bytes);
            $corte = $datos['fecha_corte'];
            $resultado = $this->lector->normalizar($datos['tipo'], $bytes);
            $resultado = $this->referencias->comprobar($datos['tipo'], $escuela, $periodo, $corte, $resultado);
            $json = json_encode($resultado, JSON_THROW_ON_ERROR);
            $huellaValidacion = hash('sha256', $json);
            $vigente = (clone $revisiones)->orderByDesc('version')->first(['version', 'sha256', 'fecha_corte', 'sha256_validacion', 'cancelado_en']);
            if ($vigente && ! $vigente->cancelado_en && $vigente->sha256 === $sha && $vigente->fecha_corte === $corte && $vigente->sha256_validacion === $huellaValidacion) {
                DB::table(self::REVISIONES)->where('id_lote', $lote)->where('version', $vigente->version)
                    ->whereNull('original_base64')->update(['original_base64' => base64_encode($bytes)]);

                return [$lote, $vigente->version];
            }

            $motivo = trim($datos['motivo_rectificacion'] ?? '');
            if ($vigente && (clone $revisiones)->whereNotNull('confirmado_en')->exists() && $motivo === '') {
                throw ValidationException::withMessages(['motivo_rectificacion' => 'Indica el motivo al rectificar un lote confirmado.']);
            }
            $version = ((int) ($vigente?->version ?? 0)) + 1;
            DB::table(self::REVISIONES)->insert([
                'id_lote' => $lote, 'version' => $version, 'id_usuario' => $cuenta, 'fecha_corte' => $corte,
                'motivo_rectificacion' => $motivo === '' ? null : $motivo,
                'original_base64' => base64_encode($bytes), 'sha256' => $sha, 'sha256_validacion' => $huellaValidacion, 'resultado' => $json,
            ]);

            return [$lote, $version];
        });
    }

    public function original(int $persona, int $id, int $version): string
    {
        $revision = $this->accesibles($persona)
            ->join(self::REVISIONES.' as r', 'r.id_lote', '=', 'lote.id_lote')
            ->where('lote.id_lote', $id)->where('r.version', $version)->whereNotNull('r.original_base64')
            ->firstOrFail(['r.original_base64', 'r.sha256']);
        $bytes = base64_decode($revision->original_base64, true);
        abort_if($bytes === false || ! hash_equals($revision->sha256, hash('sha256', $bytes)), 503);

        return $bytes;
    }

    public function historialNotas(int $persona, int $cuenta): LengthAwarePaginator
    {
        return $this->accesibles($persona)->join('seguimiento_estudiante.auditoria_notas as a', 'a.id_lote', '=', 'lote.id_lote')
            ->where('a.id_cuenta', $cuenta)->where('a.id_persona', $persona)
            ->orderByDesc('a.registrado_en')->orderByDesc('a.id_lote')->orderByDesc('a.version')
            ->paginate(10, ['a.*', 'lote.referencia'], 'auditoria')->withQueryString();
    }

    public function reintentarCola(int $persona, int $id, int $version): int
    {
        $lote = $this->accesibles($persona)->where('lote.id_lote', $id)->first(['lote.id_lote']);
        throw_if($lote === null, ModelNotFoundException::class);

        return $this->cola->reintentarPendientes($id, $version);
    }

    public function confirmar(int $persona, int $cuenta, int $id, int $version, string $decision = 'confirmar'): void
    {
        DB::transaction(function () use ($persona, $cuenta, $id, $version, $decision): void {
            $lote = $this->accesibles($persona)->where('lote.id_lote', $id)
                ->lock('for update of lote')->first(['lote.*']);
            throw_if($lote === null, ModelNotFoundException::class);
            throw_if($this->ambitos($persona)->where('ambito.id_escuela', $lote->id_escuela)
                ->where('ambito.id_periodo', $lote->id_periodo)->sharedLock()->first(['ambito.id_persona']) === null, ModelNotFoundException::class);

            $revisiones = DB::table(self::REVISIONES)->where('id_lote', $id);
            $revision = (clone $revisiones)->orderByDesc('version')->first();
            if ($revision === null || (int) $revision->version !== $version) {
                throw ValidationException::withMessages(['revision' => 'La revisión cambió. Abre la revisión más reciente.']);
            }
            $ahora = now('America/Lima')->toIso8601String();
            if ($decision === 'cancelar' && $lote->tipo === 'notas' && $revision->confirmado_en === null) {
                $revisiones->where('version', $version)->whereNull('cancelado_en')->update(['cancelado_en' => $ahora]);

                return;
            }
            if ($revision->cancelado_en !== null || ($decision !== 'confirmar' && ($lote->tipo !== 'notas' || $decision !== 'reemplazar'))) {
                throw ValidationException::withMessages(['revision' => 'Esta acción no está disponible para la revisión.']);
            }
            if ($revision->confirmado_en !== null) {
                return;
            }

            $guardado = json_decode($revision->resultado, true, flags: JSON_THROW_ON_ERROR);
            if ($lote->tipo === 'notas') {
                // También protege las notas aún inexistentes y el cierre concurrente del acta.
                $this->matriculas->bloquearNotasYActas();
            }
            $actual = $this->referencias->comprobar($lote->tipo, $lote->id_escuela, $lote->id_periodo, $revision->fecha_corte, $guardado);
            if ($actual['errores'] !== [] || $actual['registros'] === [] || $actual['registros'] != $guardado['registros']) {
                throw ValidationException::withMessages(['revision' => 'Hay errores o cambiaron las referencias. Corrige o vuelve a validar el CSV.']);
            }
            $aplicado = null;
            if ($lote->tipo === 'matriculas') {
                foreach (array_chunk($actual['registros'], 200) as $grupo) {
                    $filas = [];
                    foreach ($grupo as $fila) {
                        $filas[] = [
                            'id_lote' => $id,
                            'version' => $version,
                            'id_estudiante' => $fila['id_estudiante'],
                            'id_seccion' => $fila['id_seccion'],
                            'veces' => (int) $fila['times'],
                        ];
                    }
                    DB::table('seguimiento_estudiante.matricula_corte')->insert($filas);
                }
                $aplicado = $ahora;
            }
            if ($lote->tipo === 'notas') {
                $this->notas->aplicar($revision, $actual['registros'], $persona, $cuenta, $decision === 'reemplazar');
                $aplicado = $ahora;
            }
            if ($lote->tipo === 'asistencia') {
                foreach (array_chunk($actual['registros'], 200) as $grupo) {
                    $filas = [];
                    foreach ($grupo as $fila) {
                        $filas[] = ['id_lote' => $id, 'version' => $version, 'id_estudiante' => $fila['id_estudiante'],
                            'id_seccion' => $fila['id_seccion'], 'id_detalle' => $fila['id_detalle'],
                            'total' => $fila['total'], 'faltas' => $fila['absent']];
                    }
                    DB::table('seguimiento_estudiante.asistencia_corte')->insert($filas);
                }
                $aplicado = $ahora;
            }
            $revisiones->where('version', $version)->update([
                'aplicado_en' => $aplicado,
                'confirmado_por' => $cuenta, 'confirmado_en' => $ahora,
            ]);
            if ($aplicado !== null) {
                $estudiantesActuales = array_column($actual['registros'], 'id_estudiante');
                $anteriorAplicada = DB::table(self::REVISIONES)
                    ->where('id_lote', $id)
                    ->where('version', '<', $version)
                    ->whereNotNull('aplicado_en')
                    ->orderByDesc('version')
                    ->value('resultado');
                $estudiantesPrevios = [];
                if (is_string($anteriorAplicada) && $anteriorAplicada !== '') {
                    $decodificado = json_decode($anteriorAplicada, true, flags: JSON_THROW_ON_ERROR);
                    $estudiantesPrevios = array_column($decodificado['registros'] ?? [], 'id_estudiante');
                }
                $afectados = array_values(array_unique(array_merge($estudiantesPrevios, $estudiantesActuales)));

                $this->fuentes->registrarExito(
                    fuente: 'csv_'.$lote->tipo,
                    escuela: (int) $lote->id_escuela,
                    periodo: (int) $lote->id_periodo,
                    origen: (string) $lote->referencia,
                    version: (string) $version,
                    fechaCorte: (string) $revision->fecha_corte,
                    detalle: 'Lote confirmado y proyectado para recálculo.',
                );
                $this->cola->encolar($id, $version, $afectados);
            }
        }, 3);
    }
}
