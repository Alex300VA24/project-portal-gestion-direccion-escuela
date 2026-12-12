<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE seguimiento_estudiante.programa_nivelacion
                ADD COLUMN IF NOT EXISTS cierres_historial_json JSONB NOT NULL DEFAULT '[]'::jsonb
                    CHECK (jsonb_typeof(cierres_historial_json) = 'array'),
                ADD COLUMN IF NOT EXISTS cierre_publicado_por BIGINT REFERENCES public.users (id) ON DELETE SET NULL;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE seguimiento_estudiante.programa_nivelacion
                DROP COLUMN IF EXISTS cierre_publicado_por,
                DROP COLUMN IF EXISTS cierres_historial_json;
            SQL);
    }
};
