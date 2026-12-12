<?php

namespace Tests\Support\GestionHorarios;

use Illuminate\Database\ConnectionInterface;

/** Catálogo mínimo para comprobar los contratos históricos, sin depender de seeders locales. */
final class CompatibilidadCoreFixture
{
    public static function crear(ConnectionInterface $db, bool $demanda): void
    {
        $esperada = $demanda ? 'horarios_demo_2026_ii_demanda' : 'horarios_demo_2026_ii';
        if (! app()->environment('testing') || $db->getDriverName() !== 'pgsql' || $db->getDatabaseName() !== $esperada || $db->getSchemaBuilder()->hasTable('core.plan_estudios')) {
            throw new \RuntimeException('Se requiere la base histórica de pruebas vacía y aislada.');
        }
        $db->unprepared(<<<'SQL'
CREATE SCHEMA core;
CREATE SCHEMA gestion_horarios;
CREATE TABLE core.escuela_profesional(id_escuela bigint PRIMARY KEY,nombre text);
INSERT INTO core.escuela_profesional VALUES(1,'Ingenieria Informatica');
CREATE TABLE core.plan_estudios(id_plan bigint PRIMARY KEY,id_escuela bigint,codigo text,nombre text);
INSERT INTO core.plan_estudios VALUES(1,1,'QA-HORARIOS','Plan controlado');
CREATE TABLE core.periodo_academico(id_periodo bigint PRIMARY KEY,codigo text,fecha_inicio date,fecha_fin date,estado text,anio int,tipo text,numero_semanas int);
INSERT INTO core.periodo_academico VALUES(1,'2026-II','2026-08-01','2026-12-31','ACTIVO',2026,'II',16);
CREATE TABLE core.curso(id_curso bigint PRIMARY KEY,codigo text,nombre text,horas_teoria int,horas_practica int,horas_laboratorio int);
INSERT INTO core.curso VALUES(1,'13034','Algoritmos',2,0,0);
CREATE TABLE core.curso_plan(id_curso_plan bigint PRIMARY KEY,id_curso bigint,id_plan bigint,ciclo int);
INSERT INTO core.curso_plan VALUES(1,1,1,2);
CREATE TABLE core.seccion(id_seccion bigserial PRIMARY KEY,id_periodo bigint,id_curso_plan bigint,codigo text,capacidad int,estado text DEFAULT 'ACTIVA',id_docente_responsable bigint,UNIQUE(id_periodo,id_curso_plan,codigo));
INSERT INTO core.seccion(id_periodo,id_curso_plan,codigo,capacidad) VALUES(1,1,'A',35),(1,1,'B',35);
CREATE TABLE gestion_horarios.oferta_curso(id_oferta bigint PRIMARY KEY,id_periodo bigint,id_curso_plan bigint,tipo_oferta text,docentes_minimos int,estado text);
INSERT INTO gestion_horarios.oferta_curso VALUES(1,1,1,'REGULAR',1,'OFERTADA');
CREATE TABLE gestion_horarios.actividad_academica(id_actividad bigint PRIMARY KEY,id_seccion bigint,tipo_actividad text,dia_semana text,hora_inicio time,hora_fin time);
INSERT INTO gestion_horarios.actividad_academica VALUES(1,1,'TEORIA','LUNES','08:00','10:00');
CREATE TABLE gestion_horarios.horario(id_horario bigint PRIMARY KEY,id_periodo bigint,estado text);
CREATE TABLE gestion_horarios.detalle_horario(id_detalle bigint PRIMARY KEY,id_actividad bigint,id_horario bigint);
SQL);
        if ($demanda) {
            $db->unprepared(<<<'SQL'
CREATE TABLE gestion_horarios.demanda_instantanea(id_demanda bigint PRIMARY KEY,id_periodo bigint,version int,huella text,recibida_en timestamp DEFAULT now(),requiere_revision boolean DEFAULT false);
CREATE TABLE gestion_horarios.demanda_curso(id_demanda bigint,id_curso_plan bigint,total int,manana int,tarde int);
INSERT INTO gestion_horarios.demanda_instantanea(id_demanda,id_periodo,version,huella) VALUES(1,1,1,repeat('a',64));
INSERT INTO gestion_horarios.demanda_curso VALUES(1,1,70,0,0);
SQL);
        }
    }
}
