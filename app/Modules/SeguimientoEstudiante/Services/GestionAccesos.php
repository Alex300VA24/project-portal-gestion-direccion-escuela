<?php

namespace App\Modules\SeguimientoEstudiante\Services;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AsignacionTutoriaService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class GestionAccesos
{
    private const IDENTIDAD = 'seguimiento_estudiante.identidad_cuenta';

    public const HISTORIAL = 'seguimiento_estudiante.acceso_historial';

    public const AMBITOS = [
        'coordinacion' => 'seguimiento_estudiante.coordinacion_ambito',
        'secretaria' => 'seguimiento_estudiante.secretaria_ambito',
        'tutoria' => 'seguimiento_estudiante.tutor_habilitado',
    ];

    public function ambitosDe(?int $persona): array
    {
        if ($persona === null) {
            return [];
        }

        $ambitos = [];
        foreach (self::AMBITOS as $tipo => $tabla) {
            $consulta = DB::table($tabla.' as a')
                ->join('core.escuela_profesional as e', 'e.id_escuela', '=', 'a.id_escuela')
                ->join('core.periodo_academico as p', 'p.id_periodo', '=', 'a.id_periodo');
            if ($tipo === 'tutoria') {
                $consulta->join('core.docente as d', 'd.id_docente', '=', 'a.id_docente')->where('d.id_persona', $persona);
            } else {
                $consulta->where('a.id_persona', $persona);
            }
            $ambitos[$tipo] = $consulta->orderBy('e.nombre')->orderByDesc('p.fecha_inicio')
                ->get(['a.id_escuela', 'e.nombre', 'a.id_periodo', 'p.codigo']);
        }

        return $ambitos;
    }

    public function cambiar(User $actor, array $datos): void
    {
        $respaldo = isset($datos['respaldo']) && trim((string) $datos['respaldo']) !== ''
            ? trim((string) $datos['respaldo']) : null;

        if ($datos['accion'] === 'relevo') {
            $this->relevarCoordinacion($actor, $datos, $respaldo);

            return;
        }

        DB::transaction(function () use ($actor, $datos, $respaldo) {
            SolicitudTutoriaService::bloquearAgenda();
            app(SeguimientoEstudianteService::class)->personaVinculada($actor);
            $cuenta = User::query()->lockForUpdate()->findOrFail($datos['cuenta']);
            $revision = (int) DB::table(self::HISTORIAL)->where('cuenta', $cuenta->id)->max('revision');
            if ($revision !== (int) $datos['revision']) {
                throw ValidationException::withMessages(['revision' => 'El acceso cambió. Consulta la revisión vigente.']);
            }
            $vinculo = DB::table(self::IDENTIDAD)->where('id_usuario', $cuenta->id);
            $anterior = $vinculo->value('id_persona');
            $persona = $anterior;
            $alta = $datos['accion'] === 'alta';
            $tipo = $datos['tipo'];

            if ($tipo === 'identidad') {
                if ($alta) {
                    $identidades = DB::table('seguridad.usuario')->whereRaw('lower(correo_institucional) = lower(?)', [$cuenta->email])
                        ->where('estado', 'Activo')->limit(2)->pluck('id_persona');
                    if ($identidades->count() !== 1) {
                        throw ValidationException::withMessages(['cuenta' => 'Se requiere una identidad institucional activa e inequívoca.']);
                    }
                    $persona = $identidades->first();
                    if (DB::table(self::IDENTIDAD)->where('id_persona', $persona)->where('id_usuario', '<>', $cuenta->id)->exists()) {
                        throw ValidationException::withMessages(['cuenta' => 'La identidad ya está vinculada a otra cuenta.']);
                    }
                    DB::table(self::IDENTIDAD)->updateOrInsert(['id_usuario' => $cuenta->id], ['id_persona' => $persona]);
                } else {
                    $vinculo->delete();
                    $persona = null;
                }
            } else {
                if ($persona === null) {
                    throw ValidationException::withMessages(['cuenta' => 'Vincula la identidad antes de modificar sus ámbitos.']);
                }
                $this->ambito($tipo, $alta, $persona, $datos['escuela'], $datos['periodo']);
            }

            $this->registrarHistorial(
                actor: $actor->id,
                cuenta: $cuenta->id,
                revision: $revision + 1,
                operacion: $tipo.'.'.$datos['accion'],
                personaAnterior: $anterior,
                persona: $persona,
                escuela: $datos['escuela'] ?? null,
                periodo: $datos['periodo'] ?? null,
                motivo: $datos['motivo'],
                respaldo: $respaldo,
            );
        });
    }

    public function habilitarTutorDesdeCoordinacion(
        User $actor,
        int $personaCoordinador,
        int $escuela,
        int $periodo,
        int $idDocente,
        bool $habilitar,
        string $motivo,
        ?string $respaldo = null,
    ): void {
        $respaldoLimpio = $respaldo !== null && trim($respaldo) !== '' ? trim($respaldo) : null;

        DB::transaction(function () use ($actor, $personaCoordinador, $escuela, $periodo, $idDocente, $habilitar, $motivo, $respaldoLimpio) {
            SolicitudTutoriaService::bloquearAgenda();
            $ambito = app(AsignacionTutoriaService::class)->ambitos($personaCoordinador)
                ->where('ambito.id_escuela', $escuela)->where('ambito.id_periodo', $periodo)
                ->sharedLock()->first(['ambito.id_persona']);
            throw_if($ambito === null, ModelNotFoundException::class);

            $docente = DB::table('core.docente')->where('id_docente', $idDocente)->lockForUpdate()
                ->first(['id_docente', 'id_persona', 'estado']);
            throw_if($docente === null, ModelNotFoundException::class);

            $cuentaDocente = DB::table(self::IDENTIDAD)->where('id_persona', $docente->id_persona)->value('id_usuario');
            $usuarioDocente = $cuentaDocente !== null ? User::query()->lockForUpdate()->find($cuentaDocente) : null;
            if ($habilitar && ($usuarioDocente === null || app(SeguimientoEstudianteService::class)->personaActual($usuarioDocente) !== (int) $docente->id_persona)) {
                throw ValidationException::withMessages(['id_docente' => 'El docente requiere una identidad institucional activa vinculada en el módulo.']);
            }

            $this->ambito('tutoria', $habilitar, (int) $docente->id_persona, $escuela, $periodo, 'id_docente');

            if ($usuarioDocente !== null) {
                $revision = (int) DB::table(self::HISTORIAL)->where('cuenta', $usuarioDocente->id)->max('revision');
                $this->registrarHistorial(
                    actor: $actor->id,
                    cuenta: $usuarioDocente->id,
                    revision: $revision + 1,
                    operacion: $habilitar ? 'tutoria.alta' : 'tutoria.baja',
                    personaAnterior: (int) $docente->id_persona,
                    persona: (int) $docente->id_persona,
                    escuela: $escuela,
                    periodo: $periodo,
                    motivo: $motivo,
                    respaldo: $respaldoLimpio,
                );
            }
        });
    }

    private function relevarCoordinacion(User $actor, array $datos, ?string $respaldo): void
    {
        DB::transaction(function () use ($actor, $datos, $respaldo) {
            SolicitudTutoriaService::bloquearAgenda();
            $identidad = app(SeguimientoEstudianteService::class);
            $identidad->personaVinculada($actor);

            $escuela = (int) $datos['escuela'];
            $periodo = (int) $datos['periodo'];
            $actual = DB::table(self::AMBITOS['coordinacion'])
                ->where(['id_escuela' => $escuela, 'id_periodo' => $periodo])
                ->lockForUpdate()
                ->first();
            if ($actual === null) {
                throw ValidationException::withMessages(['escuela' => 'No existe una coordinación vigente para relevar en este ámbito.']);
            }

            $cuentaSaliente = DB::table(self::IDENTIDAD)->where('id_persona', $actual->id_persona)->value('id_usuario');
            $ids = collect([(int) $datos['cuenta'], $cuentaSaliente !== null ? (int) $cuentaSaliente : null])
                ->filter()->unique()->sort()->values()->all();
            $cuentas = User::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $entrante = $cuentas->get((int) $datos['cuenta']);
            throw_if($entrante === null, ModelNotFoundException::class);
            $revision = (int) DB::table(self::HISTORIAL)->where('cuenta', $entrante->id)->max('revision');
            if ($revision !== (int) $datos['revision']) {
                throw ValidationException::withMessages(['revision' => 'El acceso cambió. Consulta la revisión vigente.']);
            }

            $personaEntrante = $identidad->personaActual($entrante);
            if ($personaEntrante === null) {
                throw ValidationException::withMessages(['cuenta' => 'La cuenta entrante requiere una identidad institucional activa vinculada.']);
            }
            if ((int) $actual->id_persona === $personaEntrante) {
                throw ValidationException::withMessages(['cuenta' => 'La cuenta seleccionada ya ejerce la coordinación en este ámbito.']);
            }

            $docenteEntrante = DB::table('core.docente')->where('id_persona', $personaEntrante)->first(['id_docente', 'estado']);
            if ($docenteEntrante) {
                $this->exigirSinTutoradosActivos((int) $docenteEntrante->id_docente, $escuela, $periodo, 'cuenta');
            }

            DB::table(self::AMBITOS['coordinacion'])
                ->where(['id_escuela' => $escuela, 'id_periodo' => $periodo])
                ->update(['id_persona' => $personaEntrante]);

            if ($cuentaSaliente !== null && $cuentas->has((int) $cuentaSaliente)) {
                $revSaliente = (int) DB::table(self::HISTORIAL)->where('cuenta', $cuentaSaliente)->max('revision');
                $this->registrarHistorial(
                    actor: $actor->id,
                    cuenta: (int) $cuentaSaliente,
                    revision: $revSaliente + 1,
                    operacion: 'coordinacion.baja',
                    personaAnterior: (int) $actual->id_persona,
                    persona: (int) $actual->id_persona,
                    escuela: $escuela,
                    periodo: $periodo,
                    motivo: $datos['motivo'],
                    respaldo: $respaldo,
                );
            }

            $this->registrarHistorial(
                actor: $actor->id,
                cuenta: $entrante->id,
                revision: $revision + 1,
                operacion: 'coordinacion.relevo',
                personaAnterior: (int) $actual->id_persona,
                persona: $personaEntrante,
                escuela: $escuela,
                periodo: $periodo,
                motivo: $datos['motivo'],
                respaldo: $respaldo,
            );
        });
    }

    private function ambito(string $tipo, bool $alta, int $persona, int $escuela, int $periodo, string $campoError = 'cuenta'): void
    {
        $clave = ['id_escuela' => $escuela, 'id_periodo' => $periodo];
        $docente = DB::table('core.docente')->where('id_persona', $persona)->first(['id_docente', 'estado']);
        if ($tipo === 'tutoria' && (! $docente || ($alta && $docente->estado !== 'Activo'))) {
            throw ValidationException::withMessages([$campoError => 'La habilitación requiere un docente activo.']);
        }
        $coordinacion = DB::table(self::AMBITOS['coordinacion'])->where($clave);
        if ($alta && $tipo === 'coordinacion' && (clone $coordinacion)->where('id_persona', '<>', $persona)->exists()) {
            throw ValidationException::withMessages(['escuela' => 'Revoca primero la designación anterior o registra un relevo.']);
        }
        if ($alta && $tipo === 'tutoria' && $coordinacion->where('id_persona', $persona)->exists()) {
            throw ValidationException::withMessages([$campoError => 'Coordinación no puede ejercer tutoría en el mismo ámbito.']);
        }
        if ($docente && (($alta && $tipo === 'coordinacion') || (! $alta && $tipo === 'tutoria'))) {
            $this->exigirSinTutoradosActivos((int) $docente->id_docente, $escuela, $periodo, $campoError);
        }
        $clave += $tipo === 'tutoria' ? ['id_docente' => $docente->id_docente] : ['id_persona' => $persona];
        $tabla = DB::table(self::AMBITOS[$tipo]);
        if ($alta) {
            $tabla->insertOrIgnore($clave);
        } else {
            $tabla->where($clave)->delete();
        }
    }

    private function exigirSinTutoradosActivos(int $idDocente, int $escuela, int $periodo, string $campoError): void
    {
        $asignados = DB::table('seguimiento_estudiante.tutor_asignacion as a')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'a.id_estudiante')
            ->where('a.id_docente', $idDocente)->where('a.id_periodo', $periodo)
            ->where('e.id_escuela', $escuela)->where('a.tipo', 'Tutoria')->where('a.estado', 'Activa')->exists();
        if ($asignados) {
            throw ValidationException::withMessages([$campoError => 'Reasigna los tutorados activos antes del cambio.']);
        }
    }

    private function registrarHistorial(
        int $actor,
        int $cuenta,
        int $revision,
        string $operacion,
        ?int $personaAnterior,
        ?int $persona,
        ?int $escuela,
        ?int $periodo,
        string $motivo,
        ?string $respaldo,
    ): void {
        DB::table(self::HISTORIAL)->insert([
            'actor' => $actor,
            'cuenta' => $cuenta,
            'revision' => $revision,
            'operacion' => $operacion,
            'persona_anterior' => $personaAnterior,
            'persona' => $persona,
            'escuela' => $escuela,
            'periodo' => $periodo,
            'motivo' => $motivo,
            'respaldo' => $respaldo,
        ]);
    }
}
