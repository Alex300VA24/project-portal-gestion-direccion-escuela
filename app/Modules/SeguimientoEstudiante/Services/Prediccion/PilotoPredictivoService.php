<?php

namespace App\Modules\SeguimientoEstudiante\Services\Prediccion;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

/**
 * Piloto predictivo en modo sombra mediante `course_failure.py` (scikit-learn).
 * Solo usa variables académicas anonimizadas y nunca altera asignaciones ni alertas.
 */
final class PilotoPredictivoService
{
    public const TABLA = 'seguimiento_estudiante.piloto_predictivo_corrida';

    /** @param array{unidad?:string,cupo?:int,periodos:list<array{periodo:string,closed:bool,rows:list<array{course:string,grade:?float,attempt:int,absence:?float,label:?int}>}>} $entrada */
    public function ejecutar(User $actor, int $escuela, int $periodoId, array $entrada): object
    {
        $datos = Validator::make($entrada, [
            'unidad' => ['nullable', 'string', 'max:50'],
            'cupo' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'periodos' => ['required', 'array', 'min:1', 'max:12'],
            'periodos.*.periodo' => ['required', 'string', 'max:30'],
            'periodos.*.closed' => ['required', 'boolean'],
            'periodos.*.rows' => ['required', 'array'],
            'periodos.*.rows.*.course' => ['required', 'string', 'max:80'],
            'periodos.*.rows.*.section' => ['nullable', 'string', 'max:20'],
            'periodos.*.rows.*.grade' => ['nullable', 'numeric'],
            'periodos.*.rows.*.attempt' => ['required', 'integer', 'min:1', 'max:20'],
            'periodos.*.rows.*.absence' => ['nullable', 'numeric', 'min:0'],
            'periodos.*.rows.*.label' => ['nullable', 'integer', 'in:0,1'],
        ])->validate();

        $unidad = mb_strtoupper(trim((string) ($datos['unidad'] ?? 'PARCIAL 1')));
        $cupo = (int) ($datos['cupo'] ?? 20);
        if (in_array($unidad, ['FINAL', 'NPR', 'P.F.', 'PF'], true)) {
            throw ValidationException::withMessages(['unidad' => 'Selecciona una evaluación parcial; FINAL, NPr y P.F. se excluyen del piloto.']);
        }

        $prevPeriodo = '';
        $periodosLimpios = [];
        $totalFilas = count($datos['periodos']);
        foreach ($datos['periodos'] as $idx => $entry) {
            if (strcmp($prevPeriodo, $entry['periodo']) >= 0) {
                throw ValidationException::withMessages(['periodos' => 'Los períodos del piloto deben ordenarse cronológicamente sin duplicados.']);
            }
            if (! $entry['closed'] && $idx !== $totalFilas - 1) {
                throw ValidationException::withMessages(['periodos' => 'Solo el período más reciente puede quedar abierto para evaluación en sombra.']);
            }
            $prevPeriodo = $entry['periodo'];

            // Garantizar anonimización estricta antes de pasar a Python
            $filasAnonimas = array_map(fn (array $row) => [
                'course' => (string) $row['course'],
                'section' => (string) ($row['section'] ?? 'A'),
                'grade' => isset($row['grade']) ? (float) $row['grade'] : null,
                'attempt' => (int) $row['attempt'],
                'absence' => isset($row['absence']) ? (float) $row['absence'] : null,
                'label' => isset($row['label']) ? (int) $row['label'] : null,
            ], $entry['rows']);

            $periodosLimpios[] = [
                'period' => (string) $entry['periodo'],
                'closed' => (bool) $entry['closed'],
                'rows' => $filasAnonimas,
            ];
        }

        $worker = app_path('Modules/SeguimientoEstudiante/Tools/prediction/course_failure.py');
        $payload = ['periods' => $periodosLimpios, 'capacity' => $cupo];
        $huella = hash('sha256', json_encode([
            hash_file('sha256', $worker),
            $escuela,
            $periodoId,
            $unidad,
            $payload,
        ], JSON_THROW_ON_ERROR));

        $existente = DB::table(self::TABLA)->where('huella', $huella)->first();
        if ($existente !== null) {
            return $existente;
        }

        $iniciado = now();
        $proceso = new Process(['python3', $worker], base_path(), [
            'OPENBLAS_NUM_THREADS' => '1',
            'OMP_NUM_THREADS' => '1',
            'MKL_NUM_THREADS' => '1',
        ]);
        $proceso->setInput(json_encode($payload, JSON_THROW_ON_ERROR));
        $proceso->setTimeout(120);
        $proceso->run();

        if (! $proceso->isSuccessful()) {
            $id = (int) DB::table(self::TABLA)->insertGetId([
                'id_escuela' => $escuela,
                'id_periodo' => $periodoId,
                'huella' => $huella,
                'unidad' => $unidad,
                'cupo' => $cupo,
                'estado' => 'Error',
                'razon_insuficiencia' => 'worker',
                'resultado_json' => json_encode(['error' => trim($proceso->getErrorOutput())], JSON_THROW_ON_ERROR),
                'ejecutado_por' => $actor->getKey(),
                'iniciado_en' => $iniciado,
                'finalizado_en' => now(),
            ]);

            return DB::table(self::TABLA)->where('id', $id)->first();
        }

        $salida = json_decode($proceso->getOutput(), true, 512, JSON_THROW_ON_ERROR);
        $estado = ($salida['status'] ?? '') === 'evaluado' ? 'Evaluado' : 'Insuficiente';

        $id = (int) DB::table(self::TABLA)->insertGetId([
            'id_escuela' => $escuela,
            'id_periodo' => $periodoId,
            'huella' => $huella,
            'unidad' => $unidad,
            'cupo' => $cupo,
            'estado' => $estado,
            'razon_insuficiencia' => $salida['reason'] ?? null,
            'resultado_json' => json_encode($salida + ['modo_sombra' => true], JSON_THROW_ON_ERROR),
            'ejecutado_por' => $actor->getKey(),
            'iniciado_en' => $iniciado,
            'finalizado_en' => now(),
        ]);

        return DB::table(self::TABLA)->where('id', $id)->first();
    }

    public function ultimaValida(int $escuela, int $periodoId): ?object
    {
        return DB::table(self::TABLA)
            ->where(['id_escuela' => $escuela, 'id_periodo' => $periodoId])
            ->whereIn('estado', ['Evaluado', 'Insuficiente'])
            ->orderByDesc('id')
            ->first();
    }
}
