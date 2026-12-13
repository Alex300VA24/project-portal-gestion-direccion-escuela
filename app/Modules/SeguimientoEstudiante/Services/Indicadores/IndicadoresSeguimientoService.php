<?php

namespace App\Modules\SeguimientoEstudiante\Services\Indicadores;

use App\Models\User;
use App\Modules\GestionMatriculas\Support\Catalogos;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\PerfilIngresoF1Service;
use App\Shared\Services\Integraciones\CalidadParaSeguimiento;
use App\Shared\Services\Integraciones\MatriculasParaRecepcion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class IndicadoresSeguimientoService
{
    public const CODIGOS = [
        'M01.04/PG-I1',
        'M01.04/PG-I2',
        'M01.04/PG-I3',
        'M01.04/PG-I4',
        'M01.04/PG-I5',
        'M01.04/PG-I6',
        'M01.04/PG-I7',
        'M01.04/PG-I8',
    ];

    public function __construct(
        private readonly CalidadParaSeguimiento $calidad,
        private readonly MatriculasParaRecepcion $matriculas,
    ) {}

    public function calcularOrigen(int $escuela, int $periodo, ?string $cohorte = null, ?array $encuestaI8 = null): array
    {
        $anio = $cohorte ?? DB::table('core.periodo_academico')->where('id_periodo', $periodo)->value('anio');
        if (! preg_match('/^[0-9]{4}$/D', (string) $anio)) {
            throw ValidationException::withMessages(['cohorte' => 'Indique el año de ingreso de la cohorte.']);
        }
        if ($encuestaI8 !== null) {
            throw ValidationException::withMessages(['archivo' => 'Adjunte el consolidado I8 con corte, revisión y referencia de campaña.']);
        }

        $ambito = "E{$escuela}/{$anio}";
        $mensajes = [
            'Faltan perfiles F1 confirmados que cubran a todos los ingresantes del período.',
            'Pendiente el consolidado de competencias generales.',
            'Pendiente el consolidado de competencias específicas.',
            'Pendiente la fuente acreditada de deserción y la metodología de Calidad.',
            'Pendientes resultados finales de actas cerradas de Matrículas.',
            'Pendiente la acreditación del egreso y del plazo esperado.',
            'Pendiente la conciliación de objetivos F4 con evidencia F7.',
            'Pendiente el consolidado autorizado de satisfacción.',
        ];
        $filas = [];
        foreach (self::CODIGOS as $i => $codigo) {
            $filas[$codigo] = ['codigo' => $codigo, 'numerador' => null, 'denominador' => null,
                'cohorte' => $ambito, 'observacion' => $mensajes[$i]];
        }
        $ingresantes = DB::table('core.estudiante as e')
            ->join('core.periodo_academico as ingreso', 'ingreso.id_periodo', '=', 'e.id_periodo_ingreso')
            ->where(['e.id_escuela' => $escuela, 'e.id_periodo_ingreso' => $periodo, 'ingreso.anio' => $anio])
            ->orderBy('e.id_estudiante')->pluck('e.id_estudiante');
        $perfiles = DB::table(PerfilIngresoF1Service::REVISIONES.' as r')
            ->join(PerfilIngresoF1Service::PERFILES.' as p', 'p.id_perfil', '=', 'r.id_perfil')
            ->whereColumn('r.version', 'p.version_actual')
            ->where(['r.id_escuela' => $escuela, 'r.id_periodo' => $periodo, 'r.alcance' => 'INGRESANTE', 'p.estado' => 'Confirmado'])
            ->whereIn('r.id_estudiante', $ingresantes)->orderBy('r.id_estudiante')
            ->get(['r.id', 'r.fecha_corte', 'r.id_estudiante', 'r.evaluaciones_json']);
        if ($ingresantes->isNotEmpty() && $perfiles->pluck('id_estudiante')->all() === $ingresantes->all()) {
            $cumplen = 0;
            $completo = true;
            foreach ($perfiles as $perfil) {
                $niveles = collect(json_decode($perfil->evaluaciones_json, true, 512, JSON_THROW_ON_ERROR))->pluck('nivel');
                if ($niveles->isEmpty() || $niveles->diff(['ADECUADO', 'INTERMEDIO', 'BAJO'])->isNotEmpty()) {
                    $completo = false;
                    break;
                }
                $cumplen += (int) $niveles->every(fn ($nivel) => $nivel === 'ADECUADO');
            }
            if ($completo) {
                $filas[self::CODIGOS[0]] = array_replace($filas[self::CODIGOS[0]], [
                    'numerador' => $cumplen, 'denominador' => $ingresantes->count(),
                    'observacion' => 'Padrón core y dimensiones F1 adecuadas. Revisiones F1: '.$perfiles->pluck('id')->implode(',').'. Corte: '.$perfiles->max('fecha_corte'),
                ]);
            }
        }

        $consolidados = DB::table(ConsolidadosAcreditados::TABLA)
            ->where(['id_escuela' => $escuela, 'id_periodo' => $periodo, 'cohorte' => $anio])
            ->orderByDesc('corte')->orderByDesc('revision')->get()->unique('codigo');
        foreach ($consolidados as $insumo) {
            $filas[$insumo->codigo] = array_replace($filas[$insumo->codigo], [
                'numerador' => $insumo->numerador, 'denominador' => $insumo->denominador,
                'observacion' => "{$insumo->referencia} · corte {$insumo->corte} · revisión {$insumo->revision} · insumo {$insumo->id}",
            ]);
        }

        $resultados = $this->matriculas->resultadosFinalesPorCurso($escuela, $periodo, (int) $anio)->groupBy('id_curso_plan');
        $codigo = self::CODIGOS[4];
        $plantilla = $filas[$codigo];
        foreach ($resultados as $curso => $detalles) {
            unset($filas[$codigo]);
            $fila = $plantilla;
            $fila['cohorte'] .= "/CP{$curso}";
            $fila['observacion'] .= ' Curso '.$detalles->first()->codigo;
            if ($detalles->every(fn ($d) => $d->estado_acta === 'Cerrada' && $d->cerrada_en !== null && $d->nota_final !== null)
                && $detalles->unique('id_estudiante')->count() === $detalles->count()) {
                $fila['numerador'] = $detalles->where('nota_final', '<', Catalogos::NOTA_APROBATORIA)->count();
                $fila['denominador'] = $detalles->count();
                $fila['observacion'] = 'Matrículas, curso '.$detalles->first()->codigo.'. Último cierre '.$detalles->max('cerrada_en')
                    .'. Huella de los detalles y actas '.hash('sha256', $detalles->toJson());
            }
            $filas[$fila['cohorte']] = $fila;
        }

        foreach ($this->calidad->cursosProyectados($periodo, $ambito) as $clave) {
            if (! isset($filas[$clave])) {
                unset($filas[$codigo]);
                $filas[$clave] = array_replace($plantilla, ['cohorte' => $clave,
                    'observacion' => 'Matrículas ya no presenta detalles vigentes para esta experiencia curricular.']);
            }
        }

        return array_values($filas);
    }

    public function sincronizarACalidad(User $actor, int $escuela, int $periodo, ?string $cohorte = null, ?array $encuestaI8 = null): array
    {
        return DB::transaction(function () use ($actor, $escuela, $periodo, $cohorte, $encuestaI8) {
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ["insumos-calidad/{$escuela}/{$periodo}"]);
            $resultados = [];
            foreach ($this->calcularOrigen($escuela, $periodo, $cohorte, $encuestaI8) as $fila) {
                $resultados[] = $this->calidad->enviarMedicion([...$fila, 'id_periodo' => $periodo], (int) $actor->getKey());
            }

            return $resultados;
        });
    }
}
