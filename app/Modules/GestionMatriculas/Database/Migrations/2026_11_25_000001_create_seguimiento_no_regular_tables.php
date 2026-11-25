<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seguimiento de la matrícula no regular (segunda y tercera matrícula de un curso): casos, bitácora
 * de seguimiento y alertas descartadas. Completa el esquema con lo que el prototipo de matrícula no
 * regular guardaba en un archivo JSON.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        Schema::create('gestion_matriculas.caso_no_regular', function (Blueprint $table) {
            $table->bigIncrements('id_caso');
            $table->bigInteger('id_estudiante');
            $table->bigInteger('id_periodo');
            $table->bigInteger('id_curso_plan');
            $table->smallInteger('veces');
            $table->string('motivo', 40)->default('Sin definir');
            $table->string('estado', 30)->default('En seguimiento');
            $table->string('origen', 20)->default('manual');
            $table->bigInteger('registrado_por');
            $table->timestampTz('registrado_en')->useCurrent();
            $table->unique(['id_estudiante', 'id_curso_plan', 'id_periodo'], 'mat_caso_est_curso_periodo_uq');
            $table->index('id_periodo', 'mat_caso_periodo_idx');
            $table->index('id_curso_plan', 'mat_caso_curso_idx');
            $table->index('registrado_por', 'mat_caso_usuario_idx');
            $table->foreign('id_estudiante', 'mat_caso_estudiante_fk')
                ->references('id_estudiante')->on('core.estudiante')->restrictOnDelete();
            $table->foreign('id_periodo', 'mat_caso_periodo_fk')
                ->references('id_periodo')->on('core.periodo_academico')->restrictOnDelete();
            $table->foreign('id_curso_plan', 'mat_caso_curso_fk')
                ->references('id_curso_plan')->on('core.curso_plan')->restrictOnDelete();
            $table->foreign('registrado_por', 'mat_caso_usuario_fk')
                ->references('id_usuario')->on('seguridad.usuario')->restrictOnDelete();
        });

        Schema::create('gestion_matriculas.bitacora_caso', function (Blueprint $table) {
            $table->bigIncrements('id_entrada');
            $table->bigInteger('id_caso');
            $table->string('categoria', 30);
            $table->string('motivo', 40)->default('Sin definir');
            $table->string('titulo', 90);
            $table->text('observacion');
            $table->text('acuerdo')->nullable();
            $table->date('fecha_seguimiento')->nullable();
            $table->string('fuente', 120)->nullable();
            $table->boolean('automatica')->default(false);
            $table->bigInteger('id_usuario')->nullable();
            $table->timestampTz('creada_en')->useCurrent();
            $table->index('id_caso', 'mat_bitacora_caso_idx');
            $table->index('id_usuario', 'mat_bitacora_usuario_idx');
            $table->foreign('id_caso', 'mat_bitacora_caso_fk')
                ->references('id_caso')->on('gestion_matriculas.caso_no_regular')->cascadeOnDelete();
            $table->foreign('id_usuario', 'mat_bitacora_usuario_fk')
                ->references('id_usuario')->on('seguridad.usuario')->nullOnDelete();
        });

        Schema::create('gestion_matriculas.alerta_descartada', function (Blueprint $table) {
            $table->string('clave', 60)->primary('mat_alerta_desc_pk');
            $table->bigInteger('id_usuario');
            $table->timestampTz('descartada_en')->useCurrent();
            $table->index('id_usuario', 'mat_alerta_desc_usuario_idx');
            $table->foreign('id_usuario', 'mat_alerta_desc_usuario_fk')
                ->references('id_usuario')->on('seguridad.usuario')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE gestion_matriculas.caso_no_regular ADD CONSTRAINT mat_caso_veces_ck CHECK (veces >= 2)');
        DB::statement("ALTER TABLE gestion_matriculas.caso_no_regular ADD CONSTRAINT mat_caso_estado_ck CHECK (estado IN ('Riesgo alto', 'En seguimiento', 'Sin contacto', 'Regularizado'))");
        DB::statement("ALTER TABLE gestion_matriculas.caso_no_regular ADD CONSTRAINT mat_caso_origen_ck CHECK (origen IN ('matricula', 'manual'))");
        DB::statement("ALTER TABLE gestion_matriculas.bitacora_caso ADD CONSTRAINT mat_bitacora_categoria_ck CHECK (categoria IN ('Académico', 'Personal', 'Administrativo'))");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        Schema::dropIfExists('gestion_matriculas.alerta_descartada');
        Schema::dropIfExists('gestion_matriculas.bitacora_caso');
        Schema::dropIfExists('gestion_matriculas.caso_no_regular');
    }
};
