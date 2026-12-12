<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE seguimiento_estudiante.tutor_habilitado
                ADD COLUMN capacidad integer NOT NULL DEFAULT 20 CHECK (capacidad > 0);
            ALTER TABLE seguimiento_estudiante.solicitud_estudiante
                ADD COLUMN id_seccion bigint REFERENCES core.seccion (id_seccion) ON DELETE RESTRICT,
                ADD COLUMN id_caso bigint REFERENCES seguimiento_estudiante.seguimiento_caso (id) ON DELETE SET NULL,
                ADD COLUMN id_alerta bigint REFERENCES seguimiento_estudiante.alerta_sat (id_alerta) ON DELETE SET NULL;
            ALTER TABLE seguimiento_estudiante.atencion
                ALTER COLUMN id_asignacion DROP NOT NULL,
                ADD COLUMN id_docente_consejero bigint REFERENCES core.docente (id_docente) ON DELETE RESTRICT,
                ADD COLUMN id_seccion bigint REFERENCES core.seccion (id_seccion) ON DELETE RESTRICT,
                ADD CONSTRAINT se_atencion_responsable_ck CHECK (id_asignacion IS NOT NULL OR id_docente_consejero IS NOT NULL);

            CREATE TABLE seguimiento_estudiante.tutoria_configuracion (
                id bigserial PRIMARY KEY,
                id_escuela bigint NOT NULL REFERENCES core.escuela_profesional,
                id_periodo bigint NOT NULL REFERENCES core.periodo_academico,
                asignacion_automatica boolean NOT NULL DEFAULT false,
                capacidad_tutor integer NOT NULL DEFAULT 20 CHECK (capacidad_tutor > 0),
                plazo_derivacion_dias integer NOT NULL DEFAULT 15 CHECK (plazo_derivacion_dias BETWEEN 1 AND 90),
                revision integer NOT NULL DEFAULT 0,
                actualizado_por bigint REFERENCES public.users,
                actualizado_en timestamptz NOT NULL DEFAULT now(),
                UNIQUE (id_escuela, id_periodo)
            );
            CREATE TABLE seguimiento_estudiante.tutoria_cambio_tutor (
                id bigserial PRIMARY KEY,
                id_estudiante bigint NOT NULL REFERENCES core.estudiante,
                id_periodo bigint NOT NULL REFERENCES core.periodo_academico,
                id_asignacion bigint NOT NULL REFERENCES seguimiento_estudiante.tutor_asignacion,
                motivo text NOT NULL,
                estado text NOT NULL DEFAULT 'Pendiente' CHECK (estado IN ('Pendiente', 'Aprobada', 'Rechazada')),
                decision_motivo text,
                resuelto_por bigint REFERENCES public.users,
                resuelto_en timestamptz,
                creado_en timestamptz NOT NULL DEFAULT now()
            );
            CREATE TABLE seguimiento_estudiante.consejeria_disponibilidad (
                id bigserial PRIMARY KEY,
                id_docente bigint NOT NULL REFERENCES core.docente,
                id_periodo bigint NOT NULL REFERENCES core.periodo_academico,
                dia_semana text NOT NULL CHECK (dia_semana IN ('LUNES', 'MARTES', 'MIERCOLES', 'JUEVES', 'VIERNES', 'SABADO')),
                hora_inicio time NOT NULL,
                hora_fin time NOT NULL,
                duracion_minutos integer NOT NULL DEFAULT 30 CHECK (duracion_minutos IN (15, 30, 45, 60)),
                modalidad text NOT NULL DEFAULT 'Presencial',
                lugar text,
                activa boolean NOT NULL DEFAULT true,
                version integer NOT NULL DEFAULT 1,
                actualizado_en timestamptz NOT NULL DEFAULT now(),
                CHECK (hora_inicio < hora_fin)
            );
            CREATE TABLE seguimiento_estudiante.consejeria_grupal (
                id bigserial PRIMARY KEY,
                id_escuela bigint NOT NULL REFERENCES core.escuela_profesional,
                id_periodo bigint NOT NULL REFERENCES core.periodo_academico,
                id_seccion bigint NOT NULL REFERENCES core.seccion,
                id_docente bigint NOT NULL REFERENCES core.docente,
                tema text NOT NULL,
                fecha_hora timestamptz NOT NULL,
                duracion_minutos integer NOT NULL DEFAULT 30 CHECK (duracion_minutos IN (15, 30, 45, 60)),
                modalidad text NOT NULL DEFAULT 'Presencial',
                lugar text,
                participantes jsonb NOT NULL DEFAULT '[]'::jsonb,
                estado text NOT NULL DEFAULT 'Programada' CHECK (estado IN ('Programada', 'Realizada', 'Cancelada')),
                creado_en timestamptz NOT NULL DEFAULT now()
            );
            CREATE TABLE seguimiento_estudiante.ficha_f5 (
                id bigserial PRIMARY KEY,
                id_atencion bigint NOT NULL REFERENCES seguimiento_estudiante.atencion,
                version integer NOT NULL DEFAULT 1,
                tipo text NOT NULL CHECK (tipo IN ('Tutoria', 'Consejeria')),
                resultado text NOT NULL CHECK (resultado IN ('ATENDIDA', 'INASISTENCIA', 'NO_REALIZADA', 'NUEVA_CONSEJERIA', 'REMITIR_TUTORIA')),
                contenido jsonb NOT NULL,
                huella char(64) NOT NULL,
                emitido_por bigint NOT NULL REFERENCES public.users,
                emitido_en timestamptz NOT NULL DEFAULT now(),
                UNIQUE (id_atencion, version)
            );
            CREATE TABLE seguimiento_estudiante.seguimiento_individual (
                id bigserial PRIMARY KEY,
                id_estudiante bigint NOT NULL REFERENCES core.estudiante,
                id_periodo bigint NOT NULL REFERENCES core.periodo_academico,
                id_atencion_origen bigint REFERENCES seguimiento_estudiante.atencion,
                objetivo text NOT NULL,
                proxima_revision date,
                estado text NOT NULL DEFAULT 'Abierto' CHECK (estado IN ('Abierto', 'Cerrado')),
                motivo_cierre text,
                cerrado_por bigint REFERENCES public.users,
                cerrado_en timestamptz,
                creado_por bigint NOT NULL REFERENCES public.users,
                creado_en timestamptz NOT NULL DEFAULT now()
            );
            CREATE TABLE seguimiento_estudiante.seguimiento_revision (
                id bigserial PRIMARY KEY,
                id_seguimiento bigint NOT NULL REFERENCES seguimiento_estudiante.seguimiento_individual ON DELETE CASCADE,
                objetivo text NOT NULL,
                observacion text NOT NULL,
                proxima_revision date,
                registrado_por bigint NOT NULL REFERENCES public.users,
                registrado_en timestamptz NOT NULL DEFAULT now()
            );
            CREATE TABLE seguimiento_estudiante.derivacion_f6 (
                id bigserial PRIMARY KEY,
                clave_envio text NOT NULL UNIQUE,
                id_atencion bigint NOT NULL REFERENCES seguimiento_estudiante.atencion,
                id_estudiante bigint NOT NULL REFERENCES core.estudiante,
                id_escuela bigint NOT NULL REFERENCES core.escuela_profesional,
                id_periodo bigint NOT NULL REFERENCES core.periodo_academico,
                id_caso_bienestar bigint,
                area_destino text NOT NULL,
                motivo text NOT NULL,
                resumen_academico text NOT NULL,
                fecha_remision timestamptz NOT NULL,
                fecha_limite date NOT NULL,
                estado text NOT NULL DEFAULT 'Remitida' CHECK (estado IN ('Pendiente entrega', 'Remitida', 'Vencida', 'Contrarreferida', 'Cerrada sin respuesta')),
                fecha_contrarreferencia timestamptz,
                recomendaciones text,
                motivo_cierre text,
                registrado_por bigint NOT NULL REFERENCES public.users,
                actualizado_en timestamptz NOT NULL DEFAULT now()
            );
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TABLE IF EXISTS seguimiento_estudiante.derivacion_f6;
            DROP TABLE IF EXISTS seguimiento_estudiante.seguimiento_revision;
            DROP TABLE IF EXISTS seguimiento_estudiante.seguimiento_individual;
            DROP TABLE IF EXISTS seguimiento_estudiante.ficha_f5;
            DROP TABLE IF EXISTS seguimiento_estudiante.consejeria_grupal;
            DROP TABLE IF EXISTS seguimiento_estudiante.consejeria_disponibilidad;
            DROP TABLE IF EXISTS seguimiento_estudiante.tutoria_cambio_tutor;
            DROP TABLE IF EXISTS seguimiento_estudiante.tutoria_configuracion;
            ALTER TABLE seguimiento_estudiante.atencion
                DROP CONSTRAINT IF EXISTS se_atencion_responsable_ck,
                DROP COLUMN IF EXISTS id_seccion,
                DROP COLUMN IF EXISTS id_docente_consejero;
            ALTER TABLE seguimiento_estudiante.atencion ALTER COLUMN id_asignacion SET NOT NULL;
            ALTER TABLE seguimiento_estudiante.solicitud_estudiante
                DROP COLUMN IF EXISTS id_alerta,
                DROP COLUMN IF EXISTS id_caso,
                DROP COLUMN IF EXISTS id_seccion;
            ALTER TABLE seguimiento_estudiante.tutor_habilitado
                DROP COLUMN IF EXISTS capacidad;
            SQL);
    }
};
