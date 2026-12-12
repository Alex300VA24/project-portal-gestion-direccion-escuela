<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE seguimiento_estudiante.recepcion_revision ADD COLUMN cancelado_en timestamptz;
            CREATE TABLE seguimiento_estudiante.auditoria_notas (
                id_lote bigint NOT NULL, version integer NOT NULL,
                id_cuenta bigint NOT NULL, id_persona bigint NOT NULL, responsable text NOT NULL,
                registrado_en timestamptz NOT NULL DEFAULT now(), cambios jsonb NOT NULL,
                sha256 char(64) NOT NULL, PRIMARY KEY (id_lote, version),
                FOREIGN KEY (id_lote, version) REFERENCES seguimiento_estudiante.recepcion_revision (id_lote, version)
            );
            CREATE INDEX auditoria_notas_cuenta_fecha ON seguimiento_estudiante.auditoria_notas (id_cuenta, registrado_en DESC)');
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE seguimiento_estudiante.auditoria_notas;
            ALTER TABLE seguimiento_estudiante.recepcion_revision DROP COLUMN cancelado_en');
    }
};
