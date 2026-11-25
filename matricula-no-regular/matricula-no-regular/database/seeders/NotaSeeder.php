<?php

namespace Database\Seeders;

use App\Models\Nota;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Notas de demostración para alumno@portal.local (no se cargan en producción). */
class NotaSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $alumno = User::where('email', 'alumno@portal.local')->first();
        $profesor = User::where('email', 'profesor@portal.local')->first();
        if (! $alumno) {
            return;
        }

        // [curso, periodo, nota, estado, comentario del profesor]
        $demo = [
            ['Algoritmos y Programación', '2026-I', 15.00, Nota::VALIDADA, null],
            ['Física General', '2026-I', 9.50, Nota::OBSERVADA, 'Verifica la nota en el acta del periodo.'],
            ['Estructura de Datos', '2026-II', 12.00, Nota::PENDIENTE, null],
            ['Computación Gráfica', '2026-II', 16.50, Nota::PENDIENTE, null],
        ];

        foreach ($demo as [$curso, $periodo, $valor, $estado, $comentario]) {
            $nota = Nota::firstOrNew(['user_id' => $alumno->id, 'curso' => $curso, 'periodo' => $periodo]);
            $nota->fill(['ciclo' => Nota::cicloDe($curso), 'nota' => $valor, 'observacion' => 'Dato de demostración']);
            $revisada = $estado !== Nota::PENDIENTE && $profesor;
            $nota->forceFill([
                'estado' => $estado,
                'comentario_profesor' => $comentario,
                'revisado_por' => $revisada ? $profesor->id : null,
                'revisado_at' => $revisada ? now() : null,
            ])->save();
        }
    }
}
