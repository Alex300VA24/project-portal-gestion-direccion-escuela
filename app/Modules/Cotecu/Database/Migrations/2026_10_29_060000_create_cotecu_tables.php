<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        Schema::create('cotecu.planes_curriculares', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('id_plan');
            $table->string('nombre', 200);
            // Año en que el documento entró en vigencia: lo captura el
            // director de escuela al subir un plan (Pantalla Planes
            // curriculares) y es lo que muestra la fila del
            // listado. Nullable por seguridad: una fila sin año se
            // muestra con «—» en vez de romper la consulta.
            $table->integer('anio')->nullable();
            $table->string('archivo_url', 500);
            $table->timestamps();
            $table->index('id_plan', 'cotecu_plan_id_plan_idx');
            $table->foreign('id_plan', 'cotecu_plan_id_plan_fk')
                ->references('id_plan')
                ->on('core.plan_estudios')
                ->restrictOnDelete();
        });

        Schema::create('cotecu.silabos', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('id_curso_plan');
            $table->bigInteger('id_periodo');
            $table->bigInteger('id_profesor');
            $table->string('archivo_url', 500);
            $table->timestamps();
            $table->index('id_curso_plan', 'cotecu_silabo_curso_plan_idx');
            $table->index('id_periodo', 'cotecu_silabo_periodo_idx');
            $table->index('id_profesor', 'cotecu_silabo_profesor_idx');
            $table->foreign('id_curso_plan', 'cotecu_silabo_curso_plan_fk')
                ->references('id_curso_plan')
                ->on('core.curso_plan')
                ->restrictOnDelete();
            $table->foreign('id_periodo', 'cotecu_silabo_periodo_fk')
                ->references('id_periodo')
                ->on('core.periodo_academico')
                ->restrictOnDelete();
            $table->foreign('id_profesor', 'cotecu_silabo_profesor_fk')
                ->references('id_usuario')
                ->on('seguridad.usuario')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        Schema::dropIfExists('cotecu.silabos');
        Schema::dropIfExists('cotecu.planes_curriculares');
    }
};
