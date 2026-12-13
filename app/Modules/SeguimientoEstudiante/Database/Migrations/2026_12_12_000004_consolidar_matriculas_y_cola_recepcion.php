<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE seguimiento_estudiante.matricula_corte (
                id_lote bigint NOT NULL,
                version integer NOT NULL,
                id_estudiante bigint NOT NULL REFERENCES core.estudiante,
                id_seccion bigint NOT NULL REFERENCES core.seccion,
                veces integer NOT NULL CHECK (veces BETWEEN 1 AND 10),
                PRIMARY KEY (id_lote, version, id_estudiante, id_seccion),
                FOREIGN KEY (id_lote, version) REFERENCES seguimiento_estudiante.recepcion_revision (id_lote, version)
            );
            CREATE VIEW seguimiento_estudiante.v_matricula_corte AS
                SELECT m.*, l.id_escuela, l.id_periodo, r.fecha_corte, r.aplicado_en
                FROM seguimiento_estudiante.matricula_corte m
                JOIN seguimiento_estudiante.recepcion_revision r USING (id_lote, version)
                JOIN seguimiento_estudiante.recepcion_lote l USING (id_lote)
                WHERE NOT EXISTS (
                    SELECT 1 FROM seguimiento_estudiante.recepcion_revision nueva
                    WHERE nueva.id_lote = r.id_lote AND nueva.version > r.version AND nueva.aplicado_en IS NOT NULL
                );
            CREATE TABLE seguimiento_estudiante.recepcion_trabajo (
                id_lote bigint NOT NULL,
                version integer NOT NULL,
                estado text NOT NULL DEFAULT 'Pendiente' CHECK (estado IN ('Pendiente', 'Procesando', 'Completado', 'Con errores')),
                job_uuid uuid,
                reservado_hasta timestamptz,
                despachado_en timestamptz NOT NULL DEFAULT now(),
                actualizado_en timestamptz NOT NULL DEFAULT now(),
                PRIMARY KEY (id_lote, version),
                FOREIGN KEY (id_lote, version) REFERENCES seguimiento_estudiante.recepcion_revision (id_lote, version)
            );
            CREATE TABLE seguimiento_estudiante.recepcion_trabajo_item (
                id_lote bigint NOT NULL,
                version integer NOT NULL,
                id_estudiante bigint NOT NULL REFERENCES core.estudiante,
                estado text NOT NULL DEFAULT 'Pendiente' CHECK (estado IN ('Pendiente', 'Procesado', 'Error')),
                intentos integer NOT NULL DEFAULT 0,
                ultimo_error text,
                procesado_en timestamptz,
                actualizado_en timestamptz NOT NULL DEFAULT now(),
                PRIMARY KEY (id_lote, version, id_estudiante),
                FOREIGN KEY (id_lote, version) REFERENCES seguimiento_estudiante.recepcion_trabajo (id_lote, version)
            );
            CREATE INDEX se_recepcion_trabajo_item_pendientes_idx
                ON seguimiento_estudiante.recepcion_trabajo_item (id_lote, version, estado, id_estudiante);
            CREATE TABLE seguimiento_estudiante.fuente_sincronizacion (
                id bigserial PRIMARY KEY,
                fuente text NOT NULL,
                id_escuela bigint REFERENCES core.escuela_profesional,
                id_periodo bigint REFERENCES core.periodo_academico,
                origen text NOT NULL,
                version text,
                fecha_corte date,
                estado text NOT NULL CHECK (estado IN ('Vigente', 'Sin datos', 'Error')),
                detalle text,
                ultima_verificacion_en timestamptz NOT NULL DEFAULT now(),
                ultimo_exito_en timestamptz
            );
            CREATE UNIQUE INDEX se_fuente_sincronizacion_ambito_uq
                ON seguimiento_estudiante.fuente_sincronizacion (fuente, COALESCE(id_escuela, 0), COALESCE(id_periodo, 0));
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TABLE IF EXISTS seguimiento_estudiante.fuente_sincronizacion;
            DROP TABLE IF EXISTS seguimiento_estudiante.recepcion_trabajo_item;
            DROP TABLE IF EXISTS seguimiento_estudiante.recepcion_trabajo;
            DROP VIEW IF EXISTS seguimiento_estudiante.v_matricula_corte;
            DROP TABLE IF EXISTS seguimiento_estudiante.matricula_corte;
            SQL);
    }
};
