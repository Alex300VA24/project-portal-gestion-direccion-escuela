<?php

namespace App\Modules\SeguimientoEstudiante\Services\Indicadores;

use App\Modules\SeguimientoEstudiante\Services\Informes\InformeF7Service;
use App\Modules\SeguimientoEstudiante\Services\Secretaria\CsvReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class ConsolidadosAcreditados
{
    public const TABLA = 'seguimiento_estudiante.insumo_acreditado';

    public function importar(string $csv, int $escuela, int $periodo, int $cohorte, int $actor): void
    {
        $archivo = (new CsvReader)->read($csv);
        $hoyLima = now('America/Lima')->toDateString();
        DB::transaction(function () use ($archivo, $escuela, $periodo, $cohorte, $actor, $hoyLima) {
            foreach ($archivo['rows'] as $fila) {
                if (count($archivo['headers']) !== count($fila['values'])) {
                    throw ValidationException::withMessages(['archivo' => "La fila {$fila['line']} no coincide con las columnas del encabezado."]);
                }
                $datos = Validator::make(array_combine($archivo['headers'], $fila['values']), [
                    'codigo' => ['required', 'in:M01.04/PG-I2,M01.04/PG-I3,M01.04/PG-I7,M01.04/PG-I8'],
                    'corte' => ['required', 'date_format:Y-m-d', "before_or_equal:{$hoyLima}"],
                    'revision' => ['required', 'integer', 'between:1,2147483647'],
                    'id_f7' => ['required_if:codigo,M01.04/PG-I7', 'nullable', 'integer', 'min:1'],
                    'referencia' => ['required', 'string', 'max:255'],
                    'numerador' => ['required', 'integer', 'min:0', 'lte:denominador'],
                    'denominador' => ['required', 'integer', 'between:0,2147483647'],
                ])->validate();
                $datos['id_f7'] = ($datos['id_f7'] ?? '') === '' ? null : (int) $datos['id_f7'];
                if ($datos['id_f7'] !== null && ! DB::table(InformeF7Service::CONSOLIDADOS)
                    ->where(['id' => $datos['id_f7'], 'id_escuela' => $escuela, 'id_periodo' => $periodo])
                    ->whereIn('tipo', ['Tutoria', 'General'])->whereRaw('emitido_en::date <= ?', [$datos['corte']])->exists()) {
                    throw ValidationException::withMessages(['archivo' => "La fila {$fila['line']} requiere un F7 consolidado de Tutoría del ámbito y corte."]);
                }
                $clave = ['id_escuela' => $escuela, 'id_periodo' => $periodo, 'cohorte' => $cohorte,
                    'codigo' => $datos['codigo'], 'corte' => $datos['corte'], 'revision' => $datos['revision']];
                $tabla = DB::table(self::TABLA);
                $tabla->insertOrIgnore([...$datos, ...$clave, 'registrado_por' => $actor]);
                $igual = $tabla->where($clave)->where([
                    'numerador' => $datos['numerador'], 'denominador' => $datos['denominador'], 'referencia' => $datos['referencia'], 'id_f7' => $datos['id_f7'],
                ])->exists();
                if (! $igual) {
                    throw ValidationException::withMessages(['archivo' => "La fila {$fila['line']} modifica una revisión registrada. Incremente la revisión."]);
                }
            }
        });
    }
}
