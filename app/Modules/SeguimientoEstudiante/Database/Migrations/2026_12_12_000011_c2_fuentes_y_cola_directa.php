<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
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
                CHECK (tipo::text = ANY (ARRAY['matriculas', 'notas', 'asistencia', 'matriculas_directo']::text[]));
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE seguimiento_estudiante.recepcion_lote
                DROP CONSTRAINT IF EXISTS recepcion_lote_tipo_check;
            ALTER TABLE seguimiento_estudiante.recepcion_lote
                ADD CONSTRAINT recepcion_lote_tipo_check
                CHECK (tipo::text = ANY (ARRAY['matriculas', 'notas', 'asistencia']::text[]));
            SQL);
    }
};
