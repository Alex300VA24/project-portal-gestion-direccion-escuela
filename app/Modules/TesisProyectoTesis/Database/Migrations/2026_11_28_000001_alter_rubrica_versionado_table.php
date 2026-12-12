<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rúbrica por versiones gestionada por el Director: Borrador → Vigente → Historica.
 * Siempre hay a lo sumo una versión vigente y un solo borrador (índices únicos parciales).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            ALTER TABLE tesis.rubrica
                ADD COLUMN uuid UUID NOT NULL DEFAULT gen_random_uuid(),
                ADD COLUMN creada_en TIMESTAMPTZ NOT NULL DEFAULT now(),
                ADD COLUMN creada_por BIGINT,
                ADD COLUMN publicada_en TIMESTAMPTZ,
                ADD COLUMN publicada_por BIGINT,
                ADD COLUMN nota_publicacion TEXT,
                ADD CONSTRAINT tes_rubrica_uuid_uq UNIQUE (uuid),
                ADD CONSTRAINT tes_rubrica_creada_por_fk FOREIGN KEY (creada_por) REFERENCES seguridad.usuario(id_usuario) ON DELETE RESTRICT,
                ADD CONSTRAINT tes_rubrica_publicada_por_fk FOREIGN KEY (publicada_por) REFERENCES seguridad.usuario(id_usuario) ON DELETE RESTRICT;

            -- Datos previos: solo la versión vigente más alta sigue vigente; el resto queda como historial.
            UPDATE tesis.rubrica SET estado = 'Historica'
                WHERE estado <> 'Vigente'
                   OR id_rubrica <> (SELECT id_rubrica FROM tesis.rubrica WHERE estado = 'Vigente' ORDER BY version DESC, id_rubrica DESC LIMIT 1);
            UPDATE tesis.rubrica SET publicada_en = creada_en WHERE publicada_en IS NULL;

            ALTER TABLE tesis.rubrica
                ADD CONSTRAINT tes_rubrica_estado_ck CHECK (estado IN ('Borrador', 'Vigente', 'Historica')),
                ADD CONSTRAINT tes_rubrica_publicada_ck CHECK (estado = 'Borrador' OR publicada_en IS NOT NULL);

            CREATE UNIQUE INDEX tes_rubrica_una_vigente_uq ON tesis.rubrica (estado) WHERE estado = 'Vigente';
            CREATE UNIQUE INDEX tes_rubrica_un_borrador_uq ON tesis.rubrica (estado) WHERE estado = 'Borrador';
            CREATE INDEX tes_rubrica_creada_por_idx ON tesis.rubrica(creada_por);
            CREATE INDEX tes_rubrica_publicada_por_idx ON tesis.rubrica(publicada_por);
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // El borrador no existía en el modelo anterior y ninguna revisión lo usa (sus criterios se borran en cascada).
        DB::unprepared(<<<'SQL'
            DELETE FROM tesis.rubrica WHERE estado = 'Borrador';
            DROP INDEX IF EXISTS tesis.tes_rubrica_publicada_por_idx;
            DROP INDEX IF EXISTS tesis.tes_rubrica_creada_por_idx;
            DROP INDEX IF EXISTS tesis.tes_rubrica_un_borrador_uq;
            DROP INDEX IF EXISTS tesis.tes_rubrica_una_vigente_uq;
            ALTER TABLE tesis.rubrica
                DROP CONSTRAINT IF EXISTS tes_rubrica_publicada_ck,
                DROP CONSTRAINT IF EXISTS tes_rubrica_estado_ck,
                DROP CONSTRAINT IF EXISTS tes_rubrica_publicada_por_fk,
                DROP CONSTRAINT IF EXISTS tes_rubrica_creada_por_fk,
                DROP CONSTRAINT IF EXISTS tes_rubrica_uuid_uq,
                DROP COLUMN IF EXISTS nota_publicacion,
                DROP COLUMN IF EXISTS publicada_por,
                DROP COLUMN IF EXISTS publicada_en,
                DROP COLUMN IF EXISTS creada_por,
                DROP COLUMN IF EXISTS creada_en,
                DROP COLUMN IF EXISTS uuid;
            SQL);
    }
};
