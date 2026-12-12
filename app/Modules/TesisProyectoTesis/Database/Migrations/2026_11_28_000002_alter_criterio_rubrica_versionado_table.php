<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Criterios editables en el borrador: uuid público para las rutas, estado Activo/Inactivo («quitar» no borra)
 * y descripción única entre los criterios activos de una misma versión.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            UPDATE tesis.criterio_rubrica SET estado = 'Inactivo' WHERE estado <> 'Activo';
            ALTER TABLE tesis.criterio_rubrica
                ADD COLUMN uuid UUID NOT NULL DEFAULT gen_random_uuid(),
                ADD CONSTRAINT tes_criterio_uuid_uq UNIQUE (uuid),
                ADD CONSTRAINT tes_criterio_estado_ck CHECK (estado IN ('Activo', 'Inactivo')),
                ADD CONSTRAINT tes_criterio_descripcion_ck CHECK (btrim(descripcion) <> '');
            CREATE UNIQUE INDEX tes_criterio_descripcion_activa_uq
                ON tesis.criterio_rubrica (id_rubrica, lower(btrim(descripcion))) WHERE estado = 'Activo';
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS tesis.tes_criterio_descripcion_activa_uq;
            ALTER TABLE tesis.criterio_rubrica
                DROP CONSTRAINT IF EXISTS tes_criterio_descripcion_ck,
                DROP CONSTRAINT IF EXISTS tes_criterio_estado_ck,
                DROP CONSTRAINT IF EXISTS tes_criterio_uuid_uq,
                DROP COLUMN IF EXISTS uuid;
            SQL);
    }
};
