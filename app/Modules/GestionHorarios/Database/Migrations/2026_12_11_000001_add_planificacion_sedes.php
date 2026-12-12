<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE gestion_horarios.declaracion_disponibilidad
    ADD COLUMN habilitado_valle BOOLEAN NOT NULL DEFAULT false,
    ADD COLUMN dia_valle VARCHAR(10),
    ADD COLUMN franjas_valle JSONB NOT NULL DEFAULT '[]',
    ADD COLUMN version_configuracion BIGINT NOT NULL DEFAULT 0,
    ADD CONSTRAINT ck_declaracion_valle CHECK (
        (dia_valle IS NULL OR (habilitado_valle AND dia_valle IN ('LUNES','MARTES','MIERCOLES','JUEVES','VIERNES','SABADO')))
        AND jsonb_typeof(franjas_valle) = 'array'
        AND (habilitado_valle OR franjas_valle = '[]'::jsonb)
    );
CREATE TABLE gestion_horarios.calendario_periodo (
    id_periodo BIGINT PRIMARY KEY REFERENCES core.periodo_academico(id_periodo),
    configuracion JSONB NOT NULL CHECK (jsonb_typeof(configuracion) = 'object'),
    version BIGINT NOT NULL DEFAULT 1 CHECK (version > 0)
);
CREATE TABLE gestion_horarios.seccion_sede (
    id_seccion BIGINT PRIMARY KEY REFERENCES core.seccion(id_seccion),
    sede VARCHAR(24) NOT NULL CHECK (sede IN ('TRUJILLO','VALLE_JEQUETEPEQUE')),
    poblacion_estimada INTEGER NOT NULL CHECK (poblacion_estimada > 0)
);
CREATE TABLE gestion_horarios.ambiente_sede (
    id_ambiente BIGINT PRIMARY KEY REFERENCES core.ambiente(id_ambiente),
    sede VARCHAR(24) NOT NULL CHECK (sede IN ('TRUJILLO','VALLE_JEQUETEPEQUE'))
);
CREATE TABLE gestion_horarios.propuesta_sedes (
    id UUID PRIMARY KEY,
    id_periodo BIGINT NOT NULL REFERENCES core.periodo_academico(id_periodo),
    huella CHAR(64) NOT NULL,
    entrada JSONB NOT NULL,
    resultado JSONB NOT NULL,
    creado_por BIGINT NOT NULL REFERENCES public.users(id),
    creado_en TIMESTAMPTZ NOT NULL DEFAULT now()
);
COMMENT ON TABLE gestion_horarios.propuesta_sedes IS 'Propuestas conjuntas inmutables; no modifica horarios publicados ni actividades fuente.';
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP TABLE gestion_horarios.propuesta_sedes;
DROP TABLE gestion_horarios.ambiente_sede;
DROP TABLE gestion_horarios.seccion_sede;
DROP TABLE gestion_horarios.calendario_periodo;
ALTER TABLE gestion_horarios.declaracion_disponibilidad
    DROP CONSTRAINT ck_declaracion_valle,
    DROP COLUMN version_configuracion, DROP COLUMN franjas_valle,
    DROP COLUMN dia_valle, DROP COLUMN habilitado_valle;
SQL);
    }
};
