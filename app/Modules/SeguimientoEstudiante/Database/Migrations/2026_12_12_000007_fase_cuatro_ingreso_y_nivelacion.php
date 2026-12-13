<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE seguimiento_estudiante.perfil_ingreso
                ADD COLUMN id_escuela BIGINT REFERENCES core.escuela_profesional (id_escuela) ON DELETE RESTRICT,
                ADD COLUMN id_periodo BIGINT REFERENCES core.periodo_academico (id_periodo) ON DELETE RESTRICT,
                ADD COLUMN anio_ingreso INTEGER,
                ADD COLUMN modalidad_ingreso VARCHAR(60),
                ADD COLUMN estado VARCHAR(30) NOT NULL DEFAULT 'Incompleto'
                    CHECK (estado IN ('Incompleto', 'Pendiente confirmación', 'Confirmado')),
                ADD COLUMN version_actual INTEGER NOT NULL DEFAULT 0,
                ADD COLUMN huella_actual CHAR(64),
                ADD COLUMN confirmado_por BIGINT REFERENCES public.users (id) ON DELETE SET NULL,
                ADD COLUMN confirmado_en TIMESTAMPTZ;

            ALTER TABLE seguimiento_estudiante.programa_nivelacion
                ADD COLUMN meta_eficacia NUMERIC(5,2),
                ADD COLUMN escala_min NUMERIC(6,2) NOT NULL DEFAULT 0,
                ADD COLUMN escala_max NUMERIC(6,2) NOT NULL DEFAULT 20,
                ADD COLUMN umbral_aprobatorio NUMERIC(6,2) NOT NULL DEFAULT 11,
                ADD COLUMN referencia_aprobacion TEXT,
                ADD COLUMN version_cierre INTEGER NOT NULL DEFAULT 0,
                ADD COLUMN eficacia_json JSONB,
                ADD COLUMN creado_por BIGINT REFERENCES public.users (id) ON DELETE SET NULL;

            ALTER TABLE seguimiento_estudiante.nivelacion_participante
                ADD COLUMN origen VARCHAR(20) NOT NULL DEFAULT 'MANUAL'
                    CHECK (origen IN ('AUTOMATICA', 'VOLUNTARIA', 'MANUAL')),
                ADD COLUMN asignado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
                ADD COLUMN finalizado_en TIMESTAMPTZ;

            CREATE TABLE seguimiento_estudiante.nivelacion_configuracion (
                id BIGSERIAL PRIMARY KEY,
                id_escuela BIGINT NOT NULL REFERENCES core.escuela_profesional (id_escuela) ON DELETE RESTRICT,
                anio_inicio INTEGER NOT NULL DEFAULT 2026 CHECK (anio_inicio BETWEEN 2020 AND 2100),
                id_periodo_inicio BIGINT REFERENCES core.periodo_academico (id_periodo) ON DELETE SET NULL,
                meta_eficacia_defecto NUMERIC(5,2) NOT NULL DEFAULT 70.00 CHECK (meta_eficacia_defecto BETWEEN 0 AND 100),
                revision INTEGER NOT NULL DEFAULT 0,
                actualizado_por BIGINT REFERENCES public.users (id) ON DELETE SET NULL,
                actualizado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
                UNIQUE (id_escuela)
            );

            CREATE TABLE seguimiento_estudiante.nivelacion_criterio_diagnostico (
                id BIGSERIAL PRIMARY KEY,
                id_escuela BIGINT NOT NULL REFERENCES core.escuela_profesional (id_escuela) ON DELETE RESTRICT,
                id_periodo BIGINT NOT NULL REFERENCES core.periodo_academico (id_periodo) ON DELETE RESTRICT,
                id_dimension BIGINT NOT NULL REFERENCES seguimiento_estudiante.dimension_brecha (id_dimension) ON DELETE RESTRICT,
                componente VARCHAR(30) NOT NULL DEFAULT 'conocimientos'
                    CHECK (componente IN ('conocimientos', 'procedimental', 'actitudinal')),
                escala_min NUMERIC(6,2) NOT NULL,
                escala_max NUMERIC(6,2) NOT NULL,
                umbral_bajo NUMERIC(6,2) NOT NULL,
                umbral_intermedio NUMERIC(6,2) NOT NULL,
                estado VARCHAR(20) NOT NULL DEFAULT 'Borrador'
                    CHECK (estado IN ('Borrador', 'Vigente', 'Reemplazado')),
                version INTEGER NOT NULL DEFAULT 1,
                simulacion BOOLEAN NOT NULL DEFAULT true,
                fuente_escala VARCHAR(150) NOT NULL,
                referencia_aprobacion VARCHAR(250),
                autoridad VARCHAR(120),
                vigente_desde DATE,
                vigente_hasta DATE,
                huella CHAR(64) NOT NULL,
                creado_por BIGINT NOT NULL REFERENCES public.users (id) ON DELETE RESTRICT,
                aprobado_por BIGINT REFERENCES public.users (id) ON DELETE SET NULL,
                aprobado_en TIMESTAMPTZ,
                creado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
                CHECK (escala_max > escala_min),
                CHECK (umbral_bajo > escala_min AND umbral_bajo < umbral_intermedio),
                CHECK (umbral_intermedio <= escala_max)
            );
            CREATE INDEX se_niv_crit_diag_scope_idx
                ON seguimiento_estudiante.nivelacion_criterio_diagnostico (id_escuela, id_periodo, id_dimension, estado);

            CREATE TABLE seguimiento_estudiante.perfil_ingreso_revision (
                id BIGSERIAL PRIMARY KEY,
                id_perfil BIGINT NOT NULL REFERENCES seguimiento_estudiante.perfil_ingreso (id_perfil) ON DELETE CASCADE,
                id_estudiante BIGINT NOT NULL REFERENCES core.estudiante (id_estudiante) ON DELETE RESTRICT,
                id_escuela BIGINT NOT NULL REFERENCES core.escuela_profesional (id_escuela) ON DELETE RESTRICT,
                id_periodo BIGINT NOT NULL REFERENCES core.periodo_academico (id_periodo) ON DELETE RESTRICT,
                version INTEGER NOT NULL,
                alcance VARCHAR(30) NOT NULL DEFAULT 'INGRESANTE'
                    CHECK (alcance IN ('INGRESANTE', 'ANTECEDENTE_NO_RETROACTIVO')),
                modalidad_ingreso VARCHAR(60),
                procedencia_json JSONB NOT NULL DEFAULT '{}'::jsonb,
                evaluaciones_json JSONB NOT NULL DEFAULT '{}'::jsonb,
                faltantes_json JSONB NOT NULL DEFAULT '[]'::jsonb,
                errores_json JSONB NOT NULL DEFAULT '[]'::jsonb,
                estado VARCHAR(30) NOT NULL
                    CHECK (estado IN ('Incompleto', 'Pendiente confirmación', 'Confirmado')),
                huella CHAR(64) NOT NULL,
                fuente VARCHAR(120) NOT NULL,
                referencia VARCHAR(250) NOT NULL,
                fecha_corte DATE NOT NULL,
                registrado_por BIGINT NOT NULL REFERENCES public.users (id) ON DELETE RESTRICT,
                confirmado_por BIGINT REFERENCES public.users (id) ON DELETE SET NULL,
                confirmado_en TIMESTAMPTZ,
                creado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
                UNIQUE (id_perfil, version)
            );

            CREATE TABLE seguimiento_estudiante.incidencia_ingreso (
                id BIGSERIAL PRIMARY KEY,
                tipo VARCHAR(20) NOT NULL CHECK (tipo IN ('F1_DATOS', 'F3_EVALUACION')),
                id_estudiante BIGINT NOT NULL REFERENCES core.estudiante (id_estudiante) ON DELETE RESTRICT,
                id_escuela BIGINT NOT NULL REFERENCES core.escuela_profesional (id_escuela) ON DELETE RESTRICT,
                id_periodo BIGINT NOT NULL REFERENCES core.periodo_academico (id_periodo) ON DELETE RESTRICT,
                id_dimension BIGINT REFERENCES seguimiento_estudiante.dimension_brecha (id_dimension) ON DELETE RESTRICT,
                id_programa BIGINT REFERENCES seguimiento_estudiante.programa_nivelacion (id_programa) ON DELETE CASCADE,
                id_grupo BIGINT REFERENCES seguimiento_estudiante.nivelacion_grupo (id_grupo) ON DELETE CASCADE,
                codigo_error VARCHAR(40) NOT NULL,
                estado VARCHAR(25) NOT NULL DEFAULT 'Abierta'
                    CHECK (estado IN ('Abierta', 'Resuelta', 'Fuera de alcance')),
                fuente VARCHAR(120),
                referencia VARCHAR(250),
                detalle TEXT NOT NULL,
                abierta_en TIMESTAMPTZ NOT NULL DEFAULT now(),
                resuelta_en TIMESTAMPTZ,
                actualizado_en TIMESTAMPTZ NOT NULL DEFAULT now()
            );
            CREATE INDEX se_incidencia_ingreso_abiertas_idx
                ON seguimiento_estudiante.incidencia_ingreso (id_escuela, id_periodo, estado, tipo);

            CREATE TABLE seguimiento_estudiante.nivelacion_diagnostico (
                id BIGSERIAL PRIMARY KEY,
                id_estudiante BIGINT NOT NULL REFERENCES core.estudiante (id_estudiante) ON DELETE RESTRICT,
                id_criterio BIGINT NOT NULL REFERENCES seguimiento_estudiante.nivelacion_criterio_diagnostico (id) ON DELETE RESTRICT,
                id_perfil_revision BIGINT NOT NULL REFERENCES seguimiento_estudiante.perfil_ingreso_revision (id) ON DELETE CASCADE,
                puntaje NUMERIC(6,2),
                nivel VARCHAR(20) NOT NULL CHECK (nivel IN ('BAJO', 'INTERMEDIO', 'ADECUADO', 'PENDIENTE_DATOS')),
                obligatoriedad VARCHAR(20) NOT NULL CHECK (obligatoriedad IN ('OBLIGATORIO', 'VOLUNTARIO', 'NO_APLICA')),
                estado_ubicacion VARCHAR(25) NOT NULL
                    CHECK (estado_ubicacion IN ('PENDIENTE_OFERTA', 'INSCRITO', 'NO_REQUIERE', 'FUERA_DE_ALCANCE')),
                id_participante BIGINT REFERENCES seguimiento_estudiante.nivelacion_participante (id_participante) ON DELETE SET NULL,
                activo BOOLEAN NOT NULL DEFAULT true,
                huella CHAR(64) NOT NULL,
                version INTEGER NOT NULL DEFAULT 1,
                historial_json JSONB NOT NULL DEFAULT '[]'::jsonb,
                creado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
                actualizado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
                UNIQUE (id_estudiante, id_criterio)
            );

            CREATE TABLE seguimiento_estudiante.nivelacion_resultado_entrega (
                id BIGSERIAL PRIMARY KEY,
                clave_entrega TEXT NOT NULL UNIQUE,
                id_programa BIGINT NOT NULL REFERENCES seguimiento_estudiante.programa_nivelacion (id_programa) ON DELETE CASCADE,
                id_grupo BIGINT NOT NULL REFERENCES seguimiento_estudiante.nivelacion_grupo (id_grupo) ON DELETE CASCADE,
                id_participante BIGINT NOT NULL REFERENCES seguimiento_estudiante.nivelacion_participante (id_participante) ON DELETE CASCADE,
                id_criterio BIGINT NOT NULL REFERENCES seguimiento_estudiante.nivelacion_criterio_evaluacion (id_criterio) ON DELETE RESTRICT,
                version INTEGER NOT NULL DEFAULT 1,
                nota_inicial NUMERIC(6,2),
                nota_final NUMERIC(6,2),
                clasificacion VARCHAR(20) CHECK (clasificacion IN ('BAJO', 'INTERMEDIO', 'ADECUADO')),
                fuente VARCHAR(120) NOT NULL,
                referencia VARCHAR(250) NOT NULL,
                observado_en TIMESTAMPTZ NOT NULL,
                valido_hasta DATE,
                huella CHAR(64) NOT NULL,
                recomendacion TEXT,
                estado VARCHAR(20) NOT NULL CHECK (estado IN ('Procesada', 'Incompleta')),
                registrado_por BIGINT NOT NULL REFERENCES public.users (id) ON DELETE RESTRICT,
                creado_en TIMESTAMPTZ NOT NULL DEFAULT now()
            );
            CREATE INDEX se_niv_res_entrega_part_idx
                ON seguimiento_estudiante.nivelacion_resultado_entrega (id_participante, id_criterio, version);
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TABLE IF EXISTS seguimiento_estudiante.nivelacion_resultado_entrega;
            DROP TABLE IF EXISTS seguimiento_estudiante.nivelacion_diagnostico;
            DROP TABLE IF EXISTS seguimiento_estudiante.incidencia_ingreso;
            DROP TABLE IF EXISTS seguimiento_estudiante.perfil_ingreso_revision;
            DROP TABLE IF EXISTS seguimiento_estudiante.nivelacion_criterio_diagnostico;
            DROP TABLE IF EXISTS seguimiento_estudiante.nivelacion_configuracion;
            ALTER TABLE seguimiento_estudiante.nivelacion_participante
                DROP COLUMN IF EXISTS finalizado_en,
                DROP COLUMN IF EXISTS asignado_en,
                DROP COLUMN IF EXISTS origen;
            ALTER TABLE seguimiento_estudiante.programa_nivelacion
                DROP COLUMN IF EXISTS creado_por,
                DROP COLUMN IF EXISTS eficacia_json,
                DROP COLUMN IF EXISTS version_cierre,
                DROP COLUMN IF EXISTS referencia_aprobacion,
                DROP COLUMN IF EXISTS umbral_aprobatorio,
                DROP COLUMN IF EXISTS escala_max,
                DROP COLUMN IF EXISTS escala_min,
                DROP COLUMN IF EXISTS meta_eficacia;
            ALTER TABLE seguimiento_estudiante.perfil_ingreso
                DROP COLUMN IF EXISTS confirmado_en,
                DROP COLUMN IF EXISTS confirmado_por,
                DROP COLUMN IF EXISTS huella_actual,
                DROP COLUMN IF EXISTS version_actual,
                DROP COLUMN IF EXISTS estado,
                DROP COLUMN IF EXISTS modalidad_ingreso,
                DROP COLUMN IF EXISTS anio_ingreso,
                DROP COLUMN IF EXISTS id_periodo,
                DROP COLUMN IF EXISTS id_escuela;
            SQL);
    }
};
