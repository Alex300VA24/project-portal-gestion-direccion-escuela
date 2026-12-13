<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seguimiento_estudiante.insumo_acreditado', function (Blueprint $t) {
            $t->id();
            $t->foreignId('id_escuela')->constrained('core.escuela_profesional', 'id_escuela');
            $t->foreignId('id_periodo')->constrained('core.periodo_academico', 'id_periodo');
            $t->integer('cohorte');
            $t->string('codigo', 20);
            $t->foreignId('id_f7')->nullable()->constrained('seguimiento_estudiante.informe_f7_consolidado');
            $t->date('corte');
            $t->integer('revision');
            $t->string('referencia');
            $t->integer('numerador');
            $t->integer('denominador');
            $t->foreignId('registrado_por')->constrained('users');
            $t->timestampTz('registrado_en')->useCurrent();
            $t->unique(['id_escuela', 'id_periodo', 'cohorte', 'codigo', 'corte', 'revision'], 'se_insumo_acreditado_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seguimiento_estudiante.insumo_acreditado');
    }
};
