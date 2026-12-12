<?php

namespace App\Modules\GestionHorarios\Services;

use App\Models\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;

final class PropuestasHorarios
{
    public function __construct(private readonly ConnectionInterface $db) {}

    public static function mensajeAcademico(array $entrada, string $mensaje): string
    {
        $secciones = array_column($entrada['secciones'], null, 'id');
        $etiquetas = [];
        foreach ($entrada['actividades'] as $a) {
            if (ctype_digit((string) $a['id'])) {
                continue;
            }
            $s = $secciones[$a['seccion_id']];
            $etiqueta = $s['nombre'].' · sección '.$s['etiqueta'].' · '.(['T' => 'Teoría', 'P' => 'Práctica', 'LAB' => 'Laboratorio'][$a['tipo']]);
            $etiquetas[$a['id']] = $etiqueta;
            foreach ($a['duraciones'] as $n => $_) {
                $etiquetas[$a['id'].':'.($n + 1)] = $etiqueta.' · sesión '.($n + 1);
            }
        }

        return strtr($mensaje, $etiquetas);
    }

    public static function huella(array $datos): string
    {
        foreach (['sesiones', 'alcance', 'operacion', 'tiempo_limite', 'objetivo_generacion'] as $k) {
            unset($datos[$k]);
        }
        $ordenar = function (array $a) use (&$ordenar): array {
            if (! array_is_list($a)) {
                ksort($a);
            } foreach ($a as &$v) {
                if (is_array($v)) {
                    $v = $ordenar($v);
                }
            }

            return $a;
        };

        return hash('sha256', json_encode($ordenar($datos), JSON_THROW_ON_ERROR));
    }

    public function leer(string $id): array
    {
        $p = $this->db->table('gestion_horarios.propuesta_sedes as p')->join('gestion_horarios.horario as h', 'h.id_horario', '=', 'p.id_horario')->where('p.id', $id)->first(['p.*', 'h.estado', 'h.version', 'h.aprobado_en', 'h.publicado_en']);
        abort_unless($p, 404);
        $entrada = json_decode($p->entrada, true, 512, JSON_THROW_ON_ERROR);
        foreach ($entrada['secciones'] as &$seccion) {
            if (! isset($seccion['plan_id'])) {
                $core = $this->db->table('core.seccion as s')->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')->where('s.id_seccion', $seccion['id'])->where('s.id_periodo', $p->id_periodo)->first(['cp.id_plan', 'c.codigo']);
                abort_unless($core, 404);
                $seccion['plan_id'] = (string) $core->id_plan;
                $seccion['curso_codigo'] = $core->codigo;
            }
        }
        unset($seccion);
        abort_if(array_diff(array_column($entrada['secciones'], 'plan_id'), ContextoAcademicoHorarios::planes()->pluck('id_plan')->all()), 404);

        return ['registro' => $p, 'entrada' => $entrada, 'resultado' => json_decode($p->resultado, true, 512, JSON_THROW_ON_ERROR)];
    }

    public function registrar(User $usuario, array $entrada, array $resultado, bool $borrador = false): string
    {
        PlanificacionSedes::administrar($usuario);

        return $this->db->transaction(function () use ($usuario, $entrada, $resultado, $borrador) {
            $periodo = (int) $entrada['periodo'];
            $this->db->table('core.periodo_academico')->where('id_periodo', $periodo)->lockForUpdate()->first();
            $v = 1 + (int) $this->db->table('gestion_horarios.horario')->where('id_periodo', $periodo)->where('ambito', 'CONJUNTO')->max('version');
            $h = $this->db->table('gestion_horarios.horario')->insertGetId(['id_periodo' => $periodo, 'ambito' => 'CONJUNTO', 'version' => $v, 'estado' => $borrador ? 'BORRADOR' : 'GENERADO', 'id_usuario_portal' => $usuario->getKey()], 'id_horario');
            $id = (string) Str::uuid();
            $hash = self::huella($entrada);
            $this->db->table('gestion_horarios.propuesta_sedes')->insert(['id' => $id, 'id_periodo' => $periodo, 'id_horario' => $h, 'entrada' => json_encode($entrada, JSON_THROW_ON_ERROR), 'resultado' => json_encode($resultado, JSON_THROW_ON_ERROR), 'huella' => $hash, 'creado_por' => $usuario->getKey()]);
            $this->auditar($id, 1, $entrada, $resultado, $hash, $usuario);

            return $id;
        });
    }

    private function auditar(string $id, int $revision, array $e, array $r, string $hash, User $usuario): void
    {
        $this->db->table('gestion_horarios.revision_propuesta')->insert(['propuesta' => $id, 'revision' => $revision, 'entrada' => json_encode($e, JSON_THROW_ON_ERROR), 'resultado' => json_encode($r, JSON_THROW_ON_ERROR), 'huella' => $hash, 'actor' => $usuario->getKey()]);
    }

    public function crear(User $usuario, int $periodo): string
    {
        return $this->registrar($usuario, (new MotorSedes($this->db))->entrada($periodo), ['contrato' => 'HORARIOS_RESULTADO_V1', 'estado' => 'BORRADOR', 'origen' => 'MANUAL', 'sesiones' => []], true);
    }

    public function duplicar(User $usuario, string $id): string
    {
        $p = $this->leer($id);
        $r = $p['resultado'];
        $r['origen'] = 'COPIA';
        $r['propuesta_origen'] = $id;

        return $this->registrar($usuario, $p['entrada'], $r, true);
    }

    private function guardar(User $usuario, string $id, int $revision, array $e, array $r): void
    {
        $p = $this->leer($id)['registro'];
        if (in_array($p->estado, ['APROBADO', 'PUBLICADO', 'ARCHIVADO'], true)) {
            PlanificacionSedes::rechazar('Duplique la propuesta cerrada para editar otra versión.');
        }
        if ((int) $p->revision !== $revision) {
            PlanificacionSedes::rechazar('Otra persona modificó la propuesta. Recargue antes de guardar.');
        }
        if (in_array($p->estado, ['VALIDADO', 'EN_REVISION'], true)) {
            $this->db->table('gestion_horarios.horario')->where('id_horario', $p->id_horario)->update(['estado' => 'GENERADO']);
        }
        if (($r['estado'] ?? null) === 'BORRADOR') {
            $this->db->table('gestion_horarios.horario')->where('id_horario', $p->id_horario)->update(['estado' => 'BORRADOR']);
        }
        $hash = self::huella($e);
        $n = $this->db->table('gestion_horarios.propuesta_sedes')->where('id', $id)->where('revision', $revision)->update(['entrada' => json_encode($e, JSON_THROW_ON_ERROR), 'resultado' => json_encode($r, JSON_THROW_ON_ERROR), 'huella' => $hash, 'revision' => $revision + 1]);
        if ($n !== 1) {
            PlanificacionSedes::rechazar('La propuesta cambió durante el guardado.');
        }
        $this->auditar($id, $revision + 1, $e, $r, $hash, $usuario);
    }

    public function editar(User $usuario, string $id, int $revision, string $sesion, ?array $franja): array
    {
        PlanificacionSedes::administrar($usuario);

        return $this->db->transaction(function () use ($usuario, $id, $revision, $sesion, $franja) {
            $p = $this->leer($id);
            $periodo = (int) $p['registro']->id_periodo;
            $this->db->table('core.periodo_academico')->where('id_periodo', $periodo)->lockForUpdate()->first();
            $e = (new MotorSedes($this->db))->entrada($periodo);
            $anteriores = $p['resultado']['sesiones'] ?? [];
            $anterior = collect($anteriores)->firstWhere('sesion_motor', $sesion);
            if (($anterior['fijada'] ?? false) && ($franja === null || collect(['dia', 'inicio', 'fin', 'ambiente_id'])->contains(fn ($k) => ($franja[$k] ?? null) !== ($anterior[$k] ?? null)))) {
                PlanificacionSedes::rechazar('Quite la fijación antes de mover o eliminar esta sesión.');
            }
            $sesiones = array_values(array_filter($anteriores, fn ($s) => $s['sesion_motor'] !== $sesion));
            if ($franja !== null) {
                $a = collect($e['actividades'])->firstWhere('id', $franja['actividad_id']);
                if (isset($a['sesion_fisica_id'])) {
                    $franja += ['sesion_fisica_id' => $a['sesion_fisica_id'], 'secciones_participantes' => $a['secciones_participantes']];
                }
                $sesiones[] = ['sesion_motor' => $sesion, 'origen' => 'MANUAL', 'fijada' => (bool) ($anterior['fijada'] ?? false)] + $franja;
            }
            $e['sesiones'] = $anteriores;
            $r = (new MotorSedes($this->db))->invocar($e + ['operacion' => 'VALIDAR_HORARIO', 'sesiones_candidatas' => $sesiones, 'completa' => false]);
            if (($r['validacion_operativa']['valida'] ?? false) !== true) {
                PlanificacionSedes::rechazar(self::mensajeAcademico($e, implode(' ', $r['validacion_operativa']['errores'] ?? array_column($r['diagnosticos'] ?? [], 'detalle'))) ?: 'La sesión incumple las restricciones del periodo.');
            }
            $resultado = ['contrato' => 'HORARIOS_RESULTADO_V1', 'estado' => 'BORRADOR', 'origen' => 'MANUAL', 'sesiones' => $sesiones, 'validacion_operativa' => $r['validacion_operativa']];
            $this->guardar($usuario, $id, $revision, $e, $resultado);

            return $resultado;
        });
    }

    public function actualizarActividad(User $usuario, string $id, int $revision, string $actividad, ?int $docente, array $duraciones): void
    {
        PlanificacionSedes::administrar($usuario);
        $this->db->transaction(function () use ($usuario, $id, $revision, $actividad, $docente, $duraciones) {
            $p = $this->leer($id);
            $periodo = (int) $p['registro']->id_periodo;
            if (in_array($p['registro']->estado, ['APROBADO', 'PUBLICADO', 'ARCHIVADO'], true)) {
                PlanificacionSedes::rechazar('Duplique la propuesta cerrada para editar otra versión.');
            }
            $this->db->table('core.periodo_academico')->where('id_periodo', $periodo)->lockForUpdate()->first();
            $oferta = new PrepararOfertaSedes($this->db);
            $a = $this->db->table('gestion_horarios.actividad_planificada')->where('id', $actividad)->first();
            abort_unless($a, 404);
            $ids = $a->compartida ? $this->db->table('gestion_horarios.actividad_planificada')->where('compartida', $a->compartida)->pluck('id')->all() : [$actividad];
            $oferta->asignar($usuario, $periodo, $ids, $docente);
            $oferta->distribuirHoras($usuario, $actividad, $duraciones);
            $r = $p['resultado'];
            $r['estado'] = 'BORRADOR';
            $r['origen'] = 'MANUAL';
            unset($r['validacion_operativa'],$r['validacion_historica']);
            if (collect($r['sesiones'])->contains(fn ($s) => in_array($s['actividad_id'], $ids, true) && ($s['fijada'] ?? false))) {
                PlanificacionSedes::rechazar('Quite la fijación de las sesiones de esta actividad antes de cambiarla.');
            }
            $r['sesiones'] = array_values(array_filter($r['sesiones'], fn ($s) => ! in_array($s['actividad_id'], $ids, true)));
            $e = (new MotorSedes($this->db))->entrada($periodo);
            $this->guardar($usuario, $id, $revision, $e, $r);
        });
    }

    public function copiarDistribucion(User $usuario, string $id, int $revision, string $origen, string $destino, ?string $ambienteDestino = null): void
    {
        PlanificacionSedes::administrar($usuario);
        $this->db->transaction(function () use ($usuario, $id, $revision, $origen, $destino, $ambienteDestino) {
            $p = $this->leer($id);
            $e = (new MotorSedes($this->db))->entrada((int) $p['registro']->id_periodo);
            $acts = collect($e['actividades']);
            $fuente = $acts->where('seccion_id', $origen);
            $receptor = $acts->where('seccion_id', $destino);
            if ($fuente->isEmpty() || $receptor->isEmpty() || $origen === $destino) {
                PlanificacionSedes::rechazar('Seleccione dos secciones compatibles de la propuesta.');
            }
            $sesiones = $p['resultado']['sesiones'];
            foreach ($receptor as $a) {
                $b = $fuente->first(fn ($b) => $b['tipo'] === $a['tipo'] && ($b['subgrupo'] ?? null) === ($a['subgrupo'] ?? null) && $b['duraciones'] === $a['duraciones']);
                if (! $b || isset($a['sesion_fisica_id']) || isset($b['sesion_fisica_id'])) {
                    PlanificacionSedes::rechazar('La estructura de actividades no permite copiar esta distribución.');
                }
                $sesiones = array_values(array_filter($sesiones, fn ($s) => $s['actividad_id'] !== $a['id']));
                foreach ($p['resultado']['sesiones'] as $s) {
                    if ($s['actividad_id'] === $b['id']) {
                        $s['actividad_id'] = $a['id'];
                        $s['sesion_motor'] = $a['id'].':'.substr($s['sesion_motor'], strrpos($s['sesion_motor'], ':') + 1);
                        $anterior = collect($p['resultado']['sesiones'])->firstWhere('sesion_motor', $s['sesion_motor']);
                        $s['ambiente_id'] = $ambienteDestino ?? $anterior['ambiente_id'] ?? null;
                        if (! $s['ambiente_id']) {
                            PlanificacionSedes::rechazar('Seleccione un ambiente para la distribución de destino.');
                        }
                        $s['fijada'] = false;
                        $sesiones[] = $s;
                    }
                }
            }
            $e['sesiones'] = $p['resultado']['sesiones'];
            $v = (new MotorSedes($this->db))->invocar($e + ['operacion' => 'VALIDAR_HORARIO', 'sesiones_candidatas' => $sesiones, 'completa' => false]);
            if (! ($v['validacion_operativa']['valida'] ?? false)) {
                PlanificacionSedes::rechazar(self::mensajeAcademico($e, implode(' ', $v['validacion_operativa']['errores'] ?? array_column($v['diagnosticos'] ?? [], 'detalle'))) ?: 'Distribución incompatible.');
            }
            $r = $p['resultado'];
            $r['sesiones'] = $sesiones;
            $this->guardar($usuario, $id, $revision, $e, $r);
        });
    }

    public function fijar(User $usuario, string $id, int $revision, string $sesion, bool $valor): void
    {
        PlanificacionSedes::administrar($usuario);
        $this->db->transaction(function () use ($usuario, $id, $revision, $sesion, $valor) {
            $p = $this->leer($id);
            $r = $p['resultado'];
            $encontrada = false;
            foreach ($r['sesiones'] as &$s) {
                if ($s['sesion_motor'] === $sesion) {
                    $s['fijada'] = $valor;
                    $encontrada = true;
                }
            }
            if (! $encontrada) {
                PlanificacionSedes::rechazar('Coloque la sesión antes de fijarla.');
            }
            $this->guardar($usuario, $id, $revision, $p['entrada'], $r);
        });
    }

    public function validar(User $usuario, string $id): array
    {
        PlanificacionSedes::administrar($usuario);
        $p = $this->leer($id);
        $motor = new MotorSedes($this->db);
        $e = $motor->entrada((int) $p['registro']->id_periodo);
        $e['sesiones'] = $p['resultado']['sesiones'] ?? [];
        $r = $motor->invocar($e + ['operacion' => 'REVISAR_PROPUESTA']);
        $ok = ($r['validacion_operativa']['valida'] ?? false) && ($r['validacion_operativa']['completa'] ?? false) && ($r['validacion_historica']['cumple_reglas_con_datos_disponibles'] ?? false);
        $this->db->transaction(function () use ($usuario, $id, $p, $e, $r, $ok) {
            $this->db->table('core.periodo_academico')->where('id_periodo', $p['registro']->id_periodo)->lockForUpdate()->first();
            if (self::huella($e) !== self::huella((new MotorSedes($this->db))->entrada((int) $p['registro']->id_periodo))) {
                PlanificacionSedes::rechazar('La preparación cambió durante la validación.');
            }
            if (in_array($p['registro']->estado, ['APROBADO', 'PUBLICADO', 'ARCHIVADO'], true)) {
                return;
            }
            $resultado = array_replace($p['resultado'], ['validacion_operativa' => $r['validacion_operativa'] ?? ['valida' => false, 'errores' => array_column($r['diagnosticos'] ?? [], 'detalle')], 'validacion_historica' => $r['validacion_historica'] ?? null]);
            $this->guardar($usuario, $id, (int) $p['registro']->revision, $e, $resultado);
            $this->registrarValidacion($usuario, $p['registro']->id_horario, $ok, $r);
            $h = $this->db->table('gestion_horarios.horario')->where('id_horario', $p['registro']->id_horario)->first();
            if ($h->estado === 'BORRADOR') {
                $this->db->table('gestion_horarios.horario')->where('id_horario', $h->id_horario)->update(['estado' => 'GENERADO']);
            }
            if ($ok) {
                $this->db->table('gestion_horarios.horario')->where('id_horario', $h->id_horario)->update(['estado' => 'VALIDADO']);
            }
        });

        return $r + ['valida' => $ok];
    }

    private function registrarValidacion(User $usuario, int $horario, bool $valida, array $informe): void
    {
        $this->db->table('gestion_horarios.validacion_horario')->insert(['id_horario' => $horario, 'resultado' => $valida ? 'VALIDA' : 'INVALIDA', 'version_reglas' => 'PORTAL_CPSAT_H01_H24_V2', 'huella_propuesta' => str_repeat('0', 32), 'id_usuario_portal' => $usuario->getKey(), 'observacion' => json_encode($informe, JSON_THROW_ON_ERROR)]);
    }

    public function decidir(User $usuario, string $id, string $accion): void
    {
        abort_unless($usuario->hasRole('director_escuela', 'web'), 403);
        if (! in_array($accion, ['aprobar', 'publicar', 'archivar'], true)) {
            abort(422);
        }
        $p = $this->leer($id);
        if ($accion === 'aprobar') {
            if (in_array($p['registro']->estado, ['APROBADO', 'PUBLICADO', 'ARCHIVADO'], true)) {
                PlanificacionSedes::rechazar('Esta versión ya está cerrada. Duplíquela para preparar otra propuesta.');
            }
            if (! $this->validar($usuario, $id)['valida']) {
                PlanificacionSedes::rechazar('La propuesta no superó la validación independiente.');
            }
            $p = $this->leer($id);
        }
        $this->db->transaction(function () use ($usuario, $accion, $p) {
            $this->db->table('core.periodo_academico')->where('id_periodo', $p['registro']->id_periodo)->lockForUpdate()->first();
            $h = $this->db->table('gestion_horarios.horario')->where('id_horario', $p['registro']->id_horario)->lockForUpdate()->first();
            if (($accion === 'aprobar' && $h->estado !== 'VALIDADO') || $h->estado === 'ARCHIVADO') {
                PlanificacionSedes::rechazar('El estado de la propuesta cambió. Recargue antes de continuar.');
            }
            if ($accion !== 'archivar') {
                $e = (new MotorSedes($this->db))->entrada((int) $h->id_periodo);
                if (self::huella($e) !== $p['registro']->huella) {
                    PlanificacionSedes::rechazar('La preparación cambió. Valide nuevamente antes de aprobar o publicar.');
                }
                if ($accion === 'publicar') {
                    if ($h->estado !== 'APROBADO') {
                        PlanificacionSedes::rechazar('Apruebe la propuesta antes de publicarla.');
                    }
                    $r = (new MotorSedes($this->db))->invocar($e + ['operacion' => 'VALIDAR_HORARIO', 'sesiones_candidatas' => $p['resultado']['sesiones'], 'completa' => true]);
                    if (! ($r['validacion_operativa']['valida'] ?? false)) {
                        PlanificacionSedes::rechazar('La propuesta ya no es compatible con las condiciones vigentes.');
                    }
                    $this->registrarValidacion($usuario, $h->id_horario, true, $r);
                    $this->db->table('gestion_horarios.horario')->where('id_periodo', $h->id_periodo)->where('ambito', 'CONJUNTO')->where('estado', 'PUBLICADO')->update(['estado' => 'ARCHIVADO']);
                }
            }
            $estado = ['aprobar' => 'APROBADO', 'publicar' => 'PUBLICADO', 'archivar' => 'ARCHIVADO'][$accion];
            $this->db->table('gestion_horarios.horario')->where('id_horario', $h->id_horario)->update(['estado' => $estado, 'id_aprobado_portal' => $usuario->getKey()]);
        });
    }
}
