<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE seguimiento_estudiante.derivacion_f6
                ADD COLUMN contrarreferencia_registrada_por BIGINT REFERENCES public.users (id) ON DELETE SET NULL,
                ADD COLUMN contrarreferencia_registrada_en TIMESTAMPTZ,
                ADD COLUMN cerrado_por BIGINT REFERENCES public.users (id) ON DELETE SET NULL,
                ADD COLUMN cerrado_en TIMESTAMPTZ,
                ADD COLUMN origen_respuesta VARCHAR(20)
                    CHECK (origen_respuesta IS NULL OR origen_respuesta IN ('MANUAL', 'BIENESTAR')),
                ADD COLUMN emisor_bienestar_usuario_id BIGINT;

            CREATE INDEX se_derivacion_f6_est_periodo_idx
                ON seguimiento_estudiante.derivacion_f6 (id_estudiante, id_periodo, estado);

            CREATE INDEX se_seg_ind_est_periodo_idx
                ON seguimiento_estudiante.seguimiento_individual (id_estudiante, id_periodo, estado);
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS seguimiento_estudiante.se_seg_ind_est_periodo_idx;
            DROP INDEX IF EXISTS seguimiento_estudiante.se_derivacion_f6_est_periodo_idx;

            ALTER TABLE seguimiento_estudiante.derivacion_f6
                DROP COLUMN IF EXISTS emisor_bienestar_usuario_id,
                DROP COLUMN IF EXISTS origen_respuesta,
                DROP COLUMN IF EXISTS cerrado_en,
                DROP COLUMN IF EXISTS cerrado_por,
                DROP COLUMN IF EXISTS contrarreferencia_registrada_en,
                DROP COLUMN IF EXISTS contrarreferencia_registrada_por;
            SQL);
    }
};
