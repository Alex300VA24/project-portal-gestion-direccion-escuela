<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE seguimiento_estudiante.informe_f7 (
                id BIGSERIAL PRIMARY KEY,
                tipo VARCHAR(20) NOT NULL CHECK (tipo IN ('Tutoria', 'Consejeria')),
                id_escuela BIGINT NOT NULL REFERENCES core.escuela_profesional (id_escuela) ON DELETE RESTRICT,
                id_periodo BIGINT NOT NULL REFERENCES core.periodo_academico (id_periodo) ON DELETE RESTRICT,
                id_docente BIGINT NOT NULL REFERENCES core.docente (id_docente) ON DELETE RESTRICT,
                id_persona BIGINT NOT NULL REFERENCES core.persona (id_persona) ON DELETE RESTRICT,
                fecha_desde DATE NOT NULL,
                fecha_hasta DATE NOT NULL,
                version INTEGER NOT NULL DEFAULT 1,
                antecedentes TEXT,
                objetivos TEXT,
                resultados TEXT,
                conclusiones TEXT,
                recomendaciones TEXT,
                conteos_json JSONB NOT NULL DEFAULT '{}'::jsonb,
                huella CHAR(64) NOT NULL,
                estado VARCHAR(20) NOT NULL DEFAULT 'Borrador'
                    CHECK (estado IN ('Borrador', 'Presentado', 'Observado', 'Recibido')),
                observacion_revision TEXT,
                revisado_por BIGINT REFERENCES public.users (id) ON DELETE SET NULL,
                revisado_en TIMESTAMPTZ,
                presentado_en TIMESTAMPTZ,
                creado_por BIGINT NOT NULL REFERENCES public.users (id) ON DELETE RESTRICT,
                creado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
                actualizado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
                CHECK (fecha_hasta >= fecha_desde),
                UNIQUE (tipo, id_escuela, id_periodo, id_docente, version)
            );
            CREATE INDEX se_informe_f7_ambito_idx
                ON seguimiento_estudiante.informe_f7 (id_escuela, id_periodo, tipo, estado);

            CREATE TABLE seguimiento_estudiante.informe_f7_consolidado (
                id BIGSERIAL PRIMARY KEY,
                tipo VARCHAR(20) NOT NULL CHECK (tipo IN ('Tutoria', 'Consejeria', 'General')),
                id_escuela BIGINT NOT NULL REFERENCES core.escuela_profesional (id_escuela) ON DELETE RESTRICT,
                id_periodo BIGINT NOT NULL REFERENCES core.periodo_academico (id_periodo) ON DELETE RESTRICT,
                version INTEGER NOT NULL DEFAULT 1,
                informes_ids JSONB NOT NULL DEFAULT '[]'::jsonb,
                resumen_json JSONB NOT NULL DEFAULT '{}'::jsonb,
                huella CHAR(64) NOT NULL,
                id_plan_mejora BIGINT,
                emitido_por BIGINT NOT NULL REFERENCES public.users (id) ON DELETE RESTRICT,
                emitido_en TIMESTAMPTZ NOT NULL DEFAULT now(),
                UNIQUE (tipo, id_escuela, id_periodo, version)
            );

            CREATE TABLE seguimiento_estudiante.piloto_predictivo_corrida (
                id BIGSERIAL PRIMARY KEY,
                id_escuela BIGINT NOT NULL REFERENCES core.escuela_profesional (id_escuela) ON DELETE RESTRICT,
                id_periodo BIGINT NOT NULL REFERENCES core.periodo_academico (id_periodo) ON DELETE RESTRICT,
                huella CHAR(64) NOT NULL,
                unidad VARCHAR(50) NOT NULL,
                cupo INTEGER NOT NULL CHECK (cupo > 0),
                estado VARCHAR(20) NOT NULL CHECK (estado IN ('Evaluado', 'Insuficiente', 'Error')),
                razon_insuficiencia VARCHAR(60),
                resultado_json JSONB NOT NULL DEFAULT '{}'::jsonb,
                ejecutado_por BIGINT NOT NULL REFERENCES public.users (id) ON DELETE RESTRICT,
                iniciado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
                finalizado_en TIMESTAMPTZ NOT NULL DEFAULT now()
            );
            CREATE INDEX se_piloto_corrida_scope_idx
                ON seguimiento_estudiante.piloto_predictivo_corrida (id_escuela, id_periodo, id DESC);
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TABLE IF EXISTS seguimiento_estudiante.piloto_predictivo_corrida;
            DROP TABLE IF EXISTS seguimiento_estudiante.informe_f7_consolidado;
            DROP TABLE IF EXISTS seguimiento_estudiante.informe_f7;
            SQL);
    }
};
