<?php

namespace App\Shared\Services\Integraciones;

use App\Modules\Calidad\Services\AuditLogger;
use App\Modules\Calidad\Services\IndicatorEngine;
use App\Modules\Calidad\Services\MeasurementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Puente SeguimientoEstudiante -> Calidad siguiendo exactamente el catálogo M01.04/PG-I1..I8,
 * MeasurementService y las reglas de `calidad.plan_mejora` / `calidad.accion_mejora`.
 */
final class CalidadParaSeguimiento
{
    public function __construct(
        private readonly MeasurementService $measurements,
        private readonly IndicatorEngine $engine,
        private readonly AuditLogger $audit,
    ) {}

    public function indicadorPorCodigo(string $codigo): ?object
    {
        return DB::table('calidad.indicador')->where('codigo', $codigo)->first();
    }

    /**
     * Registra medición en `calidad.medicion_indicador` vía `MeasurementService`, respetando
     * `pendiente_definicion`, `no_calculable` y la validación oficial dentro de Calidad.
     *
     * @param  array{codigo:string,id_periodo:int,cohorte?:?string,numerador:?float,denominador:?float,observacion?:?string}  $datos
     * @return array{id:?int,codigo:string,value:?float,state:string,message:string}
     */
    public function enviarMedicion(array $datos, int $userId): array
    {
        $indicador = $this->indicadorPorCodigo($datos['codigo']);
        if ($indicador === null) {
            return ['id' => null, 'codigo' => $datos['codigo'], 'value' => null, 'state' => IndicatorEngine::PENDING_DEFINITION, 'message' => 'Indicador no encontrado en Calidad.'];
        }

        $num = $datos['numerador'] ?? null;
        $den = $datos['denominador'] ?? null;

        if ($den !== null && (float) $den <= 0.0 && $indicador->tipo_calculo !== 'conteo') {
            $calc = $this->engine->calculate($indicador->tipo_calculo, $num !== null ? (float) $num : null, (float) $den);

            return ['id' => null, 'codigo' => $datos['codigo'], 'value' => null, 'state' => $calc['state'], 'message' => 'Denominador cero: No calculable.'];
        }

        if (in_array($indicador->tipo_calculo, ['pendiente', 'cualitativo'], true)
            || (in_array($datos['codigo'], ['M01.04/PG-I4', 'M01.04/PG-I6'], true) && $indicador->estado_validacion === 'pendiente_validacion')) {
            return ['id' => null, 'codigo' => $datos['codigo'], 'value' => null, 'state' => IndicatorEngine::PENDING_DEFINITION, 'message' => 'Metodología pendiente de validación oficial en Calidad.'];
        }

        $res = $this->measurements->register([
            'id_indicador' => (int) $indicador->id_indicador,
            'id_periodo' => (int) $datos['id_periodo'],
            'cohorte' => $datos['cohorte'] ?? null,
            'numerador' => $num,
            'denominador' => $den,
            'observacion' => $datos['observacion'] ?? 'Medición sincronizada desde Seguimiento al Estudiante.',
        ], $userId);

        DB::table('calidad.medicion_indicador')->where('id_medicion', $res['id'])->update([
            'origen_datos' => 'seguimiento_estudiante',
        ]);

        return [
            'id' => $res['id'],
            'codigo' => $datos['codigo'],
            'value' => $res['value'],
            'state' => $res['state'],
            'message' => $res['message'],
        ];
    }

    /**
     * Registra un plan y su acción de mejora directamente en `calidad.plan_mejora`
     * y `calidad.accion_mejora` (sin duplicar tablas en Seguimiento) vinculado a un indicador.
     *
     * @param  array{codigo_indicador?:string,id_periodo:int,titulo:string,descripcion:string,hallazgo:string,accion_descripcion:string,fecha_limite:string,id_user_responsable:int}  $datos
     * @return array{id_plan_mejora:int,id_accion:int}
     */
    public function proponerMejora(array $datos, int $userId): array
    {
        $codigo = $datos['codigo_indicador'] ?? 'M01.04/PG-I7';
        $indicador = $this->indicadorPorCodigo($codigo)
            ?? DB::table('calidad.indicador')->where('codigo', 'like', 'M01.04/%')->orderBy('id_indicador')->first();

        if ($indicador === null) {
            throw ValidationException::withMessages([
                'indicador' => 'Calidad no tiene indicadores M01.04 cargados para vincular el plan de mejora.',
            ]);
        }

        return DB::transaction(function () use ($datos, $indicador, $userId): array {
            $hoy = now('America/Lima')->toDateString();
            $planId = (int) DB::table('calidad.plan_mejora')->insertGetId([
                'id_indicador' => $indicador->id_indicador,
                'id_periodo' => (int) $datos['id_periodo'],
                'titulo' => mb_substr($datos['titulo'], 0, 180),
                'descripcion' => $datos['descripcion'],
                'id_user_responsable' => (int) $datos['id_user_responsable'],
                'hallazgo' => $datos['hallazgo'],
                'fecha_inicio' => $hoy,
                'fecha_fin' => $datos['fecha_limite'],
                'estado' => 'Planificado',
            ], 'id_plan_mejora');

            $accionId = (int) DB::table('calidad.accion_mejora')->insertGetId([
                'id_plan_mejora' => $planId,
                'descripcion' => $datos['accion_descripcion'],
                'id_user_responsable' => (int) $datos['id_user_responsable'],
                'fecha_limite' => $datos['fecha_limite'],
                'avance_porcentaje' => 0,
                'estado' => 'Pendiente',
            ], 'id_accion');

            $this->audit->record('plan_mejora', $planId, 'crear_desde_seguimiento', null, $datos, $userId);

            return ['id_plan_mejora' => $planId, 'id_accion' => $accionId];
        });
    }
}
