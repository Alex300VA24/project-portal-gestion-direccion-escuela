<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE gestion_horarios.vacante_sede (
 id_periodo BIGINT REFERENCES core.periodo_academico(id_periodo),
 id_curso_plan BIGINT REFERENCES core.curso_plan(id_curso_plan),
 sede VARCHAR(24) CHECK (sede IN ('TRUJILLO','VALLE_JEQUETEPEQUE')),
 demanda INTEGER NOT NULL CHECK(demanda>=0), vacantes INTEGER NOT NULL CHECK(vacantes>=0),
 capacidad INTEGER CHECK(capacidad>0), capacidad_lab INTEGER CHECK(capacidad_lab>0),
 tipo VARCHAR(12) NOT NULL DEFAULT 'REGULAR' CHECK(tipo IN ('REGULAR','REPETICION')),
 ciclo_asistente INTEGER CHECK(ciclo_asistente BETWEEN 1 AND 10),
 origen VARCHAR(20) NOT NULL DEFAULT 'MANUAL', demanda_importada INTEGER,
 fuente JSONB, version BIGINT NOT NULL DEFAULT 1,
 PRIMARY KEY(id_periodo,id_curso_plan,sede,tipo)
);
CREATE TABLE gestion_horarios.seccion_planificada (
 id UUID PRIMARY KEY, id_periodo BIGINT NOT NULL REFERENCES core.periodo_academico(id_periodo),
 id_curso_plan BIGINT NOT NULL REFERENCES core.curso_plan(id_curso_plan),
 sede VARCHAR(24) NOT NULL CHECK(sede IN ('TRUJILLO','VALLE_JEQUETEPEQUE')),
 codigo VARCHAR(8) NOT NULL, tipo VARCHAR(12) NOT NULL DEFAULT 'REGULAR' CHECK(tipo IN ('REGULAR','REPETICION')),
 poblacion INTEGER NOT NULL CHECK(poblacion>0), capacidad INTEGER NOT NULL CHECK(capacidad>=poblacion),
 capacidad_lab INTEGER CHECK(capacidad_lab>0), ciclo_asistente INTEGER CHECK(ciclo_asistente BETWEEN 1 AND 10),
 activa BOOLEAN NOT NULL DEFAULT true,
 UNIQUE(id_periodo,id_curso_plan,sede,codigo,tipo)
);
CREATE TABLE gestion_horarios.actividad_planificada (
 id UUID PRIMARY KEY, seccion UUID NOT NULL REFERENCES gestion_horarios.seccion_planificada(id),
 tipo VARCHAR(3) NOT NULL CHECK(tipo IN ('T','P','LAB')),
 horas INTEGER NOT NULL CHECK(horas>0), duraciones JSONB NOT NULL,
 grupo VARCHAR(12), poblacion INTEGER NOT NULL CHECK(poblacion>0),
 docente BIGINT REFERENCES core.docente(id_docente),
 compartida UUID, participantes JSONB NOT NULL DEFAULT '[]',
 UNIQUE(seccion,tipo,grupo)
);
CREATE TABLE gestion_horarios.revision_propuesta (
 id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
 propuesta UUID NOT NULL REFERENCES gestion_horarios.propuesta_sedes(id),
 revision BIGINT NOT NULL, entrada JSONB NOT NULL, resultado JSONB NOT NULL, huella CHAR(64) NOT NULL,
 actor BIGINT NOT NULL REFERENCES public.users(id), creado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
 UNIQUE(propuesta,revision)
);
CREATE TABLE gestion_horarios.estudiante_sede (
 id_estudiante BIGINT PRIMARY KEY REFERENCES core.estudiante(id_estudiante),
 sede VARCHAR(24) NOT NULL CHECK(sede IN ('TRUJILLO','VALLE_JEQUETEPEQUE'))
);
ALTER TABLE gestion_horarios.horario
 ALTER COLUMN id_creado_por DROP NOT NULL,
 ADD COLUMN id_usuario_portal BIGINT REFERENCES public.users(id),
 ADD COLUMN id_aprobado_portal BIGINT REFERENCES public.users(id),
 ADD CONSTRAINT ck_horario_autor CHECK(id_creado_por IS NOT NULL OR id_usuario_portal IS NOT NULL),
 DROP CONSTRAINT ck_horario_aprobacion,
 ADD CONSTRAINT ck_horario_aprobacion CHECK(estado NOT IN ('APROBADO','PUBLICADO') OR
 ((id_aprobado_por IS NOT NULL OR id_aprobado_portal IS NOT NULL) AND aprobado_en IS NOT NULL));
ALTER TABLE gestion_horarios.propuesta_sedes
 ADD COLUMN id_horario BIGINT UNIQUE REFERENCES gestion_horarios.horario(id_horario),
 ADD COLUMN revision BIGINT NOT NULL DEFAULT 1;
ALTER TABLE gestion_horarios.validacion_horario ADD COLUMN id_usuario_portal BIGINT REFERENCES public.users(id);
DO $$ DECLARE p RECORD; h BIGINT; v INTEGER; BEGIN
 FOR p IN SELECT * FROM gestion_horarios.propuesta_sedes ORDER BY creado_en,id LOOP
  SELECT COALESCE(max(version),0)+1 INTO v FROM gestion_horarios.horario WHERE id_periodo=p.id_periodo AND ambito='CONJUNTO';
  INSERT INTO gestion_horarios.horario(id_periodo,ambito,version,estado,id_usuario_portal)
  VALUES(p.id_periodo,'CONJUNTO',v,'GENERADO',p.creado_por) RETURNING id_horario INTO h;
  UPDATE gestion_horarios.propuesta_sedes SET id_horario=h WHERE id=p.id;
  INSERT INTO gestion_horarios.revision_propuesta(propuesta,revision,entrada,resultado,huella,actor)
  VALUES(p.id,1,p.entrada,p.resultado,p.huella,p.creado_por);
 END LOOP;
END $$;
SQL);
        $sql = file_get_contents(dirname(__DIR__).'/Sql/03_restricciones_indices.sql');
        preg_match('/CREATE OR REPLACE FUNCTION gestion_horarios\.fn_huella_horario\(.*?\$function\$;/s', $sql, $hash);
        DB::unprepared(str_replace('fn_huella_horario(', 'fn_huella_horario_base(', $hash[0]));
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION gestion_horarios.fn_huella_horario(p_id_horario BIGINT)
RETURNS TEXT LANGUAGE sql STABLE AS $$
 SELECT COALESCE((SELECT md5(p.entrada::text||'|'||p.resultado::text||'|'||p.huella||'|'||p.revision::text)
 FROM gestion_horarios.propuesta_sedes p WHERE p.id_horario=p_id_horario),
 gestion_horarios.fn_huella_horario_base(p_id_horario));
$$;
CREATE FUNCTION gestion_horarios.fn_propuesta_inmutable() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE e TEXT; BEGIN
 SELECT estado INTO e FROM gestion_horarios.horario WHERE id_horario=OLD.id_horario;
 IF e IN ('APROBADO','PUBLICADO','ARCHIVADO') THEN RAISE EXCEPTION 'La propuesta está cerrada; duplique para editar.'; END IF;
 IF TG_OP='UPDATE' AND (NEW.id IS DISTINCT FROM OLD.id OR NEW.id_periodo IS DISTINCT FROM OLD.id_periodo OR NEW.id_horario IS DISTINCT FROM OLD.id_horario) THEN
 RAISE EXCEPTION 'La identidad de la propuesta es inmutable.'; END IF;
 IF TG_OP='DELETE' THEN RETURN OLD; END IF; RETURN NEW;
END $$;
CREATE TRIGGER trg_propuesta_inmutable BEFORE UPDATE OR DELETE ON gestion_horarios.propuesta_sedes
FOR EACH ROW EXECUTE FUNCTION gestion_horarios.fn_propuesta_inmutable();
SQL);
        preg_match('/CREATE OR REPLACE FUNCTION gestion_horarios\.fn_transicion_horario\(.*?\$function\$;/s', $sql, $transition);
        $transition = str_replace('IF NEW.id_aprobado_por IS NULL THEN', 'IF NEW.id_aprobado_por IS NULL AND NEW.id_aprobado_portal IS NULL THEN', $transition[0]);
        $transition = str_replace('NEW.id_aprobado_por := NULL;', 'NEW.id_aprobado_por := NULL; NEW.id_aprobado_portal := NULL;', $transition);
        DB::unprepared($transition);
    }

    public function down(): void
    {
        throw new RuntimeException('La reversión requiere exportar previamente las propuestas y sus revisiones.');
    }
};
