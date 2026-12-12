<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE seguimiento_estudiante.recepcion_revision
                ADD COLUMN motivo_rectificacion text,
                ADD COLUMN aplicado_en timestamptz;
            CREATE TABLE seguimiento_estudiante.asistencia_corte (
                id_lote bigint NOT NULL,
                version integer NOT NULL,
                id_estudiante bigint NOT NULL REFERENCES core.estudiante,
                id_seccion bigint NOT NULL REFERENCES core.seccion,
                id_detalle bigint NOT NULL,
                total integer NOT NULL CHECK (total > 0),
                faltas integer NOT NULL CHECK (faltas BETWEEN 0 AND total),
                PRIMARY KEY (id_lote, version, id_detalle),
                FOREIGN KEY (id_lote, version) REFERENCES seguimiento_estudiante.recepcion_revision (id_lote, version)
            );
            CREATE VIEW seguimiento_estudiante.v_asistencia_corte AS
                SELECT a.*, l.id_escuela, l.id_periodo, r.fecha_corte, r.aplicado_en
                FROM seguimiento_estudiante.asistencia_corte a
                JOIN seguimiento_estudiante.recepcion_revision r USING (id_lote, version)
                JOIN seguimiento_estudiante.recepcion_lote l USING (id_lote)
                WHERE NOT EXISTS (
                    SELECT 1 FROM seguimiento_estudiante.recepcion_revision nueva
                    WHERE nueva.id_lote = r.id_lote AND nueva.version > r.version AND nueva.aplicado_en IS NOT NULL
                );
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW seguimiento_estudiante.v_asistencia_corte;
            DROP TABLE seguimiento_estudiante.asistencia_corte;
            ALTER TABLE seguimiento_estudiante.recepcion_revision DROP COLUMN motivo_rectificacion, DROP COLUMN aplicado_en;');
    }
};
