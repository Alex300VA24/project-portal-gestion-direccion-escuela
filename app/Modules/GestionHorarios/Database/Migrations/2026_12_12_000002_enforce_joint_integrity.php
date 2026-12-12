<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE gestion_horarios.propuesta_sedes ALTER COLUMN id_horario SET NOT NULL');
        // H08 y H09 son obligatorias en el motor y en el encargo académico vigente.
        // El catálogo antiguo de demostración las declaraba blandas: corregir esa contradicción explícitamente.
        DB::table('gestion_horarios.restriccion')->whereIn('codigo', ['R-DISPONIBILIDAD', 'R-HORAS'])->whereIn('tipo', ['FUERA_DISPONIBILIDAD', 'HORAS_INCOMPLETAS'])->where('severidad', 'BLANDA')->update(['severidad' => 'DURA']);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE gestion_horarios.propuesta_sedes ALTER COLUMN id_horario DROP NOT NULL');
        // La reversión no debilita automáticamente reglas académicas obligatorias.
    }
};
