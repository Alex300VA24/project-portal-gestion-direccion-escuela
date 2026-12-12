<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE seguimiento_estudiante.sat_criterio (
                id bigserial PRIMARY KEY,
                id_escuela bigint NOT NULL REFERENCES core.escuela_profesional,
                id_periodo bigint NOT NULL REFERENCES core.periodo_academico,
                revision integer NOT NULL,
                corte date NOT NULL,
                fuente text NOT NULL,
                reglas jsonb NOT NULL,
                aprobado_por bigint NOT NULL REFERENCES public.users,
                aprobado_en timestamptz NOT NULL DEFAULT now(),
                UNIQUE (id_escuela, id_periodo, revision)
            );
            CREATE TABLE seguimiento_estudiante.sat_evaluacion (
                id bigserial PRIMARY KEY,
                id_criterio bigint NOT NULL REFERENCES seguimiento_estudiante.sat_criterio,
                id_estudiante bigint NOT NULL REFERENCES core.estudiante,
                id_seccion bigint NOT NULL REFERENCES core.seccion,
                nivel text NOT NULL CHECK (nivel IN ('NEGRA', 'ROJA', 'AMARILLA', 'SIN_INFORMACION', 'VERDE')),
                evidencia jsonb NOT NULL,
                huella char(64) NOT NULL,
                evaluado_en timestamptz NOT NULL DEFAULT now()
            );
            CREATE INDEX sat_evaluacion_consulta
                ON seguimiento_estudiante.sat_evaluacion (id_criterio, id_estudiante, id_seccion, id DESC);
            ALTER TABLE seguimiento_estudiante.alerta_sat
                ADD COLUMN id_escuela bigint REFERENCES core.escuela_profesional,
                ADD COLUMN id_seccion bigint REFERENCES core.seccion,
                ADD COLUMN senal text,
                ADD COLUMN id_evaluacion bigint REFERENCES seguimiento_estudiante.sat_evaluacion,
                ADD COLUMN requiere_revision boolean NOT NULL DEFAULT false,
                ADD COLUMN motivo text,
                ADD COLUMN resuelto_por bigint REFERENCES public.users;
            CREATE UNIQUE INDEX se_alerta_sat_corte_uq
                ON seguimiento_estudiante.alerta_sat (id_escuela, id_periodo, id_estudiante, id_seccion, senal)
                WHERE senal IS NOT NULL;
            CREATE TABLE seguimiento_estudiante.trayectoria_evaluacion (
                id bigserial PRIMARY KEY,
                id_estudiante bigint NOT NULL REFERENCES core.estudiante,
                id_periodo bigint NOT NULL REFERENCES core.periodo_academico,
                clasificacion text NOT NULL CHECK (clasificacion IN (
                    'DIFICULTADES_PERSISTENTES', 'EN_RECUPERACION', 'INDICIOS_RECUPERACION', 'ESTABLE', 'POR_VERIFICAR'
                )),
                detalle jsonb NOT NULL,
                historial jsonb NOT NULL DEFAULT '[]'::jsonb,
                huella char(64) NOT NULL,
                evaluado_en timestamptz NOT NULL DEFAULT now(),
                UNIQUE (id_estudiante, id_periodo)
            );
            CREATE TABLE seguimiento_estudiante.expediente_longitudinal (
                id bigserial PRIMARY KEY,
                id_estudiante bigint NOT NULL UNIQUE REFERENCES core.estudiante,
                ciclo text NOT NULL DEFAULT 'ACTIVO' CHECK (ciclo IN ('ACTIVO', 'CERRADO')),
                version integer NOT NULL DEFAULT 0,
                motivo_cierre text,
                respaldo_cierre text,
                cerrado_por bigint REFERENCES public.users,
                cerrado_en timestamptz,
                eventos jsonb NOT NULL DEFAULT '[]'::jsonb,
                actualizado_en timestamptz NOT NULL DEFAULT now()
            );
            CREATE TABLE seguimiento_estudiante.continuidad_registro (
                id bigserial PRIMARY KEY,
                id_estudiante bigint NOT NULL REFERENCES core.estudiante,
                id_periodo bigint NOT NULL REFERENCES core.periodo_academico,
                estado text NOT NULL CHECK (estado IN ('MATRICULADO', 'NO_MATRICULADO', 'POR_VERIFICAR', 'CAUSA_OFICIAL')),
                fuente_completa boolean NOT NULL DEFAULT false,
                sin_causa_oficial boolean NOT NULL DEFAULT false,
                causa_oficial text,
                observado_en timestamptz NOT NULL,
                fuente text NOT NULL,
                huella char(64) NOT NULL,
                version integer NOT NULL DEFAULT 1,
                registrado_por bigint REFERENCES public.users,
                registrado_en timestamptz NOT NULL DEFAULT now(),
                UNIQUE (id_estudiante, id_periodo)
            );
            CREATE TABLE seguimiento_estudiante.seguimiento_caso (
                id bigserial PRIMARY KEY,
                clave text NOT NULL,
                id_estudiante bigint NOT NULL REFERENCES core.estudiante,
                id_escuela bigint NOT NULL REFERENCES core.escuela_profesional,
                id_periodo bigint NOT NULL REFERENCES core.periodo_academico,
                origen text NOT NULL CHECK (origen IN ('CONTINUIDAD', 'SAT')),
                tipo text NOT NULL DEFAULT 'Tutoria',
                estado text NOT NULL CHECK (estado IN (
                    'Pendiente de canalización', 'Canalizado', 'Monitoreado', 'Revisión requerida', 'Cerrado'
                )),
                id_alerta bigint REFERENCES seguimiento_estudiante.alerta_sat,
                detalle jsonb NOT NULL DEFAULT '{}'::jsonb,
                actualizado_en timestamptz NOT NULL DEFAULT now(),
                UNIQUE (id_estudiante, clave)
            );
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TABLE IF EXISTS seguimiento_estudiante.seguimiento_caso;
            DROP TABLE IF EXISTS seguimiento_estudiante.continuidad_registro;
            DROP TABLE IF EXISTS seguimiento_estudiante.expediente_longitudinal;
            DROP TABLE IF EXISTS seguimiento_estudiante.trayectoria_evaluacion;
            DROP INDEX IF EXISTS seguimiento_estudiante.se_alerta_sat_corte_uq;
            ALTER TABLE seguimiento_estudiante.alerta_sat
                DROP COLUMN IF EXISTS resuelto_por,
                DROP COLUMN IF EXISTS motivo,
                DROP COLUMN IF EXISTS requiere_revision,
                DROP COLUMN IF EXISTS id_evaluacion,
                DROP COLUMN IF EXISTS senal,
                DROP COLUMN IF EXISTS id_seccion,
                DROP COLUMN IF EXISTS id_escuela;
            DROP TABLE IF EXISTS seguimiento_estudiante.sat_evaluacion;
            DROP TABLE IF EXISTS seguimiento_estudiante.sat_criterio;
            SQL);
    }
};
