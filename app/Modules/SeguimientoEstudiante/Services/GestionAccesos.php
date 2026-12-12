<?php

namespace App\Modules\SeguimientoEstudiante\Services;

use App\Models\User;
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
        DB::transaction(function () use ($actor, $datos) {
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

            DB::table(self::HISTORIAL)->insert([
                'actor' => $actor->id, 'cuenta' => $cuenta->id, 'revision' => $revision + 1,
                'operacion' => $tipo.'.'.$datos['accion'], 'persona_anterior' => $anterior, 'persona' => $persona,
                'escuela' => $datos['escuela'] ?? null, 'periodo' => $datos['periodo'] ?? null, 'motivo' => $datos['motivo'],
            ]);
        });
    }

    private function ambito(string $tipo, bool $alta, int $persona, int $escuela, int $periodo): void
    {
        $clave = ['id_escuela' => $escuela, 'id_periodo' => $periodo];
        $docente = DB::table('core.docente')->where('id_persona', $persona)->first(['id_docente', 'estado']);
        if ($tipo === 'tutoria' && (! $docente || ($alta && $docente->estado !== 'Activo'))) {
            throw ValidationException::withMessages(['cuenta' => 'La habilitación requiere un docente activo.']);
        }
        $coordinacion = DB::table(self::AMBITOS['coordinacion'])->where($clave);
        if ($alta && $tipo === 'coordinacion' && (clone $coordinacion)->where('id_persona', '<>', $persona)->exists()) {
            throw ValidationException::withMessages(['escuela' => 'Revoca primero la designación anterior.']);
        }
        if ($alta && $tipo === 'tutoria' && $coordinacion->where('id_persona', $persona)->exists()) {
            throw ValidationException::withMessages(['cuenta' => 'Coordinación no puede ejercer tutoría en el mismo ámbito.']);
        }
        if ($docente && (($alta && $tipo === 'coordinacion') || (! $alta && $tipo === 'tutoria'))) {
            $asignados = DB::table('seguimiento_estudiante.tutor_asignacion as a')
                ->join('core.estudiante as e', 'e.id_estudiante', '=', 'a.id_estudiante')
                ->where('a.id_docente', $docente->id_docente)->where('a.id_periodo', $periodo)
                ->where('e.id_escuela', $escuela)->where('a.tipo', 'Tutoria')->where('a.estado', 'Activa')->exists();
            if ($asignados) {
                throw ValidationException::withMessages(['cuenta' => 'Reasigna los tutorados activos antes del cambio.']);
            }
        }
        $clave += $tipo === 'tutoria' ? ['id_docente' => $docente->id_docente] : ['id_persona' => $persona];
        $tabla = DB::table(self::AMBITOS[$tipo]);
        if ($alta) {
            $tabla->insertOrIgnore($clave);
        } else {
            $tabla->where($clave)->delete();
        }
    }
}
