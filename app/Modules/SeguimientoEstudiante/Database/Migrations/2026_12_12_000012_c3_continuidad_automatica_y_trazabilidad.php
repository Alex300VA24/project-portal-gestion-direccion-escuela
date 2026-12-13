<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE seguimiento_estudiante.continuidad_registro
                ADD COLUMN IF NOT EXISTS modo_registro VARCHAR(20) NOT NULL DEFAULT 'AUTOMATICA'
                    CHECK (modo_registro IN ('AUTOMATICA', 'MANUAL')),
                ADD COLUMN IF NOT EXISTS motivo_rectificacion TEXT,
                ADD COLUMN IF NOT EXISTS referencia_documento VARCHAR(250),
                ADD COLUMN IF NOT EXISTS corte DATE,
                ADD COLUMN IF NOT EXISTS revision_fuente VARCHAR(100),
                ADD COLUMN IF NOT EXISTS origen_causa VARCHAR(120),
                ADD COLUMN IF NOT EXISTS evidencia_json JSONB NOT NULL DEFAULT '{}'::jsonb,
                ADD COLUMN IF NOT EXISTS historial_json JSONB NOT NULL DEFAULT '[]'::jsonb;

            DO $$
            DECLARE
                c_name text;
            BEGIN
                SELECT con.conname INTO c_name
                FROM pg_constraint con
                JOIN pg_class rel ON rel.oid = con.conrelid
                JOIN pg_namespace ns ON ns.oid = rel.relnamespace
                WHERE ns.nspname = 'seguimiento_estudiante'
                  AND rel.relname = 'recepcion_lote'
                  AND con.contype = 'c'
                  AND pg_get_constraintdef(con.oid) ILIKE '%tipo%';
                IF c_name IS NOT NULL THEN
                    EXECUTE format('ALTER TABLE seguimiento_estudiante.recepcion_lote DROP CONSTRAINT %I', c_name);
                END IF;
            END $$;

            ALTER TABLE seguimiento_estudiante.recepcion_lote
                ADD CONSTRAINT recepcion_lote_tipo_check
                CHECK (tipo::text = ANY (ARRAY['matriculas', 'notas', 'asistencia', 'matriculas_directo', 'continuidad']::text[]));
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE seguimiento_estudiante.recepcion_lote
                DROP CONSTRAINT IF EXISTS recepcion_lote_tipo_check;
            ALTER TABLE seguimiento_estudiante.recepcion_lote
                ADD CONSTRAINT recepcion_lote_tipo_check
                CHECK (tipo::text = ANY (ARRAY['matriculas', 'notas', 'asistencia', 'matriculas_directo']::text[]));

            ALTER TABLE seguimiento_estudiante.continuidad_registro
                DROP COLUMN IF EXISTS historial_json,
                DROP COLUMN IF EXISTS evidencia_json,
                DROP COLUMN IF EXISTS origen_causa,
                DROP COLUMN IF EXISTS revision_fuente,
                DROP COLUMN IF EXISTS corte,
                DROP COLUMN IF EXISTS referencia_documento,
                DROP COLUMN IF EXISTS motivo_rectificacion,
                DROP COLUMN IF EXISTS modo_registro;
            SQL);
    }
};
