<?php

namespace Database\Seeders;

use App\Models\CursoProfesor;
use App\Models\User;
use App\Services\DataStore;
use Illuminate\Database\Seeder;

/**
 * Asigna a profesor@portal.local los cursos de la malla para que pueda revisar las notas.
 * (Valor por defecto de desarrollo; las asignaciones se pueden recortar en la tabla curso_profesor.)
 */
class CursoProfesorSeeder extends Seeder
{
    public function run(): void
    {
        $profesor = User::where('email', 'profesor@portal.local')->first();
        if (! $profesor) {
            return;
        }

        $cursos = collect(app(DataStore::class)->cursos())->pluck('curso')->unique();

        foreach ($cursos as $curso) {
            CursoProfesor::firstOrCreate(['user_id' => $profesor->id, 'curso' => $curso]);
        }
    }
}
