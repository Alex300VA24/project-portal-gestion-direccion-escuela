<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Extiende (sin borrar datos) las tablas originales del módulo para convivir con los tres marcos:
 *  - proceso / indicador: marco de origen, versión, rol responsable, estado de validación y
 *    campos que el compendio no entrega (fórmula, objetivo, sentido) ahora admiten NULL.
 *  - medicion_indicador: cohorte, valor calculado, estado del dato y actor de `public.users`;
 *    numerador/denominador admiten NULL para distinguir "sin datos" de cero.
 *  - plan_mejora / accion_mejora: vínculo opcional a un requisito y responsable de `public.users`.
 *
 * Revertir (`down`) restaura los NOT NULL solo si no quedan filas con NULL: revierta primero la
 * migración de semillas y no cargue datos sin responsable/fórmula antes de revertir.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $this->extendProceso();
        $this->extendIndicador();
        $this->extendMeta();
        $this->extendMedicion();
        $this->extendPlanes();
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $this->revertPlanes();
        $this->revertMedicion();

        Schema::table('calidad.meta_indicador', function (Blueprint $table) {
            $table->dropColumn(['estado_validacion', 'fuente']);
        });

        $this->revertIndicador();
        $this->revertProceso();
    }

    private function extendProceso(): void
    {
        DB::statement('ALTER TABLE calidad.proceso ALTER COLUMN id_responsable DROP NOT NULL');

        Schema::table('calidad.proceso', function (Blueprint $table) {
            $table->bigInteger('id_marco')->nullable();
            $table->bigInteger('id_version_marco')->nullable();
            $table->string('responsable_rol', 160)->nullable();
            $table->string('fuente', 255)->nullable();
            $table->string('estado_verificacion', 30)->default('pendiente_validacion');
            $table->text('nota')->nullable();
            $table->smallInteger('orden')->default(0);
            $table->foreign('id_marco', 'cal_proceso_marco_fk')
                ->references('id_marco')->on('calidad.marco_calidad')->restrictOnDelete();
            $table->foreign('id_version_marco', 'cal_proceso_version_fk')
                ->references('id_version')->on('calidad.version_marco')->restrictOnDelete();
        });

        DB::statement("ALTER TABLE calidad.proceso ADD CONSTRAINT cal_proceso_estado_ck CHECK (estado_verificacion IN ('verificado', 'parcial', 'preliminar', 'pendiente_validacion'))");
    }

    private function revertProceso(): void
    {
        DB::statement('ALTER TABLE calidad.proceso DROP CONSTRAINT IF EXISTS cal_proceso_estado_ck');

        Schema::table('calidad.proceso', function (Blueprint $table) {
            $table->dropForeign('cal_proceso_marco_fk');
            $table->dropForeign('cal_proceso_version_fk');
            $table->dropColumn(['id_marco', 'id_version_marco', 'responsable_rol', 'fuente', 'estado_verificacion', 'nota', 'orden']);
        });

        DB::statement('ALTER TABLE calidad.proceso ALTER COLUMN id_responsable SET NOT NULL');
    }

    private function extendIndicador(): void
    {
        foreach (['id_proceso', 'objetivo', 'formula', 'frecuencia', 'sentido', 'id_responsable'] as $column) {
            DB::statement("ALTER TABLE calidad.indicador ALTER COLUMN {$column} DROP NOT NULL");
        }

        DB::statement('ALTER TABLE calidad.indicador DROP CONSTRAINT cal_indicador_codigo_uq');

        Schema::table('calidad.indicador', function (Blueprint $table) {
            $table->bigInteger('id_marco_origen')->nullable();
            $table->bigInteger('id_version_marco')->nullable();
            $table->string('tipo', 30)->default('institucional');
            $table->text('definicion')->nullable();
            $table->string('estado_validacion', 30)->default('pendiente_validacion');
            $table->string('tipo_calculo', 30)->default('pendiente');
            $table->string('responsable_rol', 160)->nullable();
            $table->string('fuente_documento', 255)->nullable();
            $table->text('fuente_datos')->nullable();
            $table->boolean('usa_cohorte')->default(false);
            $table->decimal('meta_referencia', 14, 4)->nullable();
            $table->string('meta_operador', 2)->nullable();
            $table->string('meta_fuente', 255)->nullable();
            $table->text('nota_validacion')->nullable();
            $table->index('id_marco_origen', 'cal_indicador_marco_idx');
            $table->foreign('id_marco_origen', 'cal_indicador_marco_fk')
                ->references('id_marco')->on('calidad.marco_calidad')->restrictOnDelete();
            $table->foreign('id_version_marco', 'cal_indicador_version_marco_fk')
                ->references('id_version')->on('calidad.version_marco')->restrictOnDelete();
        });

        DB::statement('CREATE UNIQUE INDEX cal_indicador_marco_codigo_uq ON calidad.indicador (id_marco_origen, codigo) WHERE id_marco_origen IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX cal_indicador_codigo_legacy_uq ON calidad.indicador (codigo) WHERE id_marco_origen IS NULL');
        DB::statement("ALTER TABLE calidad.indicador ADD CONSTRAINT cal_indicador_tipo_ck CHECK (tipo IN ('institucional', 'oficial', 'operativo_propuesto'))");
        DB::statement("ALTER TABLE calidad.indicador ADD CONSTRAINT cal_indicador_validacion_ck CHECK (estado_validacion IN ('verificado', 'preliminar', 'propuesto', 'pendiente_validacion'))");
        DB::statement("ALTER TABLE calidad.indicador ADD CONSTRAINT cal_indicador_calculo_ck CHECK (tipo_calculo IN ('razon_porcentual', 'razon', 'conteo', 'cualitativo', 'pendiente'))");
        DB::statement("ALTER TABLE calidad.indicador ADD CONSTRAINT cal_indicador_meta_operador_ck CHECK (meta_operador IS NULL OR meta_operador IN ('>=', '<=', '='))");
    }

    private function revertIndicador(): void
    {
        DB::statement('DROP INDEX IF EXISTS calidad.cal_indicador_marco_codigo_uq');
        DB::statement('DROP INDEX IF EXISTS calidad.cal_indicador_codigo_legacy_uq');

        DB::statement('DROP INDEX IF EXISTS calidad.cal_indicador_marco_idx');

        foreach (['cal_indicador_tipo_ck', 'cal_indicador_validacion_ck', 'cal_indicador_calculo_ck', 'cal_indicador_meta_operador_ck'] as $constraint) {
            DB::statement("ALTER TABLE calidad.indicador DROP CONSTRAINT IF EXISTS {$constraint}");
        }

        Schema::table('calidad.indicador', function (Blueprint $table) {
            $table->dropForeign('cal_indicador_marco_fk');
            $table->dropForeign('cal_indicador_version_marco_fk');
            $table->dropColumn([
                'id_marco_origen', 'id_version_marco', 'tipo', 'definicion', 'estado_validacion', 'tipo_calculo',
                'responsable_rol', 'fuente_documento', 'fuente_datos', 'usa_cohorte', 'meta_referencia',
                'meta_operador', 'meta_fuente', 'nota_validacion',
            ]);
        });

        $table = 'calidad.indicador';
        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT cal_indicador_codigo_uq UNIQUE (codigo)");

        foreach (['id_proceso', 'objetivo', 'formula', 'frecuencia', 'sentido', 'id_responsable'] as $column) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} SET NOT NULL");
        }
    }

    private function extendMeta(): void
    {
        Schema::table('calidad.meta_indicador', function (Blueprint $table) {
            $table->string('estado_validacion', 30)->default('pendiente_validacion');
            $table->string('fuente', 255)->nullable();
        });
    }

    private function extendMedicion(): void
    {
        foreach (['numerador', 'denominador', 'registrado_por'] as $column) {
            DB::statement("ALTER TABLE calidad.medicion_indicador ALTER COLUMN {$column} DROP NOT NULL");
        }

        DB::statement('ALTER TABLE calidad.medicion_indicador DROP CONSTRAINT cal_medicion_indicador_periodo_uq');

        Schema::table('calidad.medicion_indicador', function (Blueprint $table) {
            $table->string('cohorte', 40)->nullable();
            $table->decimal('valor', 18, 4)->nullable();
            $table->bigInteger('id_indicador_version')->nullable();
            $table->string('estado_calidad', 30)->default('sin_validar');
            $table->string('origen_datos', 120)->default('manual');
            $table->text('observacion')->nullable();
            $table->bigInteger('id_user_registro')->nullable();
            $table->bigInteger('id_evidencia_acred')->nullable();
            $table->foreign('id_indicador_version', 'cal_medicion_version_fk')
                ->references('id_indicador_version')->on('calidad.indicador_version')->restrictOnDelete();
            $table->foreign('id_user_registro', 'cal_medicion_user_fk')
                ->references('id')->on('public.users')->nullOnDelete();
            $table->foreign('id_evidencia_acred', 'cal_medicion_evidencia_acred_fk')
                ->references('id_evidencia_acred')->on('calidad.evidencia_acreditacion')->nullOnDelete();
        });

        DB::statement("CREATE UNIQUE INDEX cal_medicion_indicador_periodo_cohorte_uq ON calidad.medicion_indicador (id_indicador, id_periodo, COALESCE(cohorte, ''))");
        DB::statement('ALTER TABLE calidad.medicion_indicador ADD CONSTRAINT cal_medicion_numerador_ck CHECK (numerador IS NULL OR numerador >= 0)');
        DB::statement("ALTER TABLE calidad.medicion_indicador ADD CONSTRAINT cal_medicion_estado_calidad_ck CHECK (estado_calidad IN ('sin_validar', 'validado', 'observado', 'sin_datos', 'no_calculable', 'pendiente_definicion'))");
    }

    private function revertMedicion(): void
    {
        DB::statement('DROP INDEX IF EXISTS calidad.cal_medicion_indicador_periodo_cohorte_uq');
        DB::statement('ALTER TABLE calidad.medicion_indicador DROP CONSTRAINT IF EXISTS cal_medicion_numerador_ck');
        DB::statement('ALTER TABLE calidad.medicion_indicador DROP CONSTRAINT IF EXISTS cal_medicion_estado_calidad_ck');

        Schema::table('calidad.medicion_indicador', function (Blueprint $table) {
            $table->dropForeign('cal_medicion_version_fk');
            $table->dropForeign('cal_medicion_user_fk');
            $table->dropForeign('cal_medicion_evidencia_acred_fk');
            $table->dropColumn(['cohorte', 'valor', 'id_indicador_version', 'estado_calidad', 'origen_datos', 'observacion', 'id_user_registro', 'id_evidencia_acred']);
        });

        DB::statement('ALTER TABLE calidad.medicion_indicador ADD CONSTRAINT cal_medicion_indicador_periodo_uq UNIQUE (id_indicador, id_periodo)');

        foreach (['numerador', 'denominador', 'registrado_por'] as $column) {
            DB::statement("ALTER TABLE calidad.medicion_indicador ALTER COLUMN {$column} SET NOT NULL");
        }
    }

    private function extendPlanes(): void
    {
        DB::statement('ALTER TABLE calidad.plan_mejora ALTER COLUMN id_responsable DROP NOT NULL');
        DB::statement('ALTER TABLE calidad.accion_mejora ALTER COLUMN id_responsable DROP NOT NULL');
        DB::statement('ALTER TABLE calidad.plan_mejora DROP CONSTRAINT cal_plan_origen_ck');

        Schema::table('calidad.plan_mejora', function (Blueprint $table) {
            $table->bigInteger('id_requisito')->nullable();
            $table->bigInteger('id_user_responsable')->nullable();
            $table->text('hallazgo')->nullable();
            $table->text('verificacion_eficacia')->nullable();
            $table->index('id_requisito', 'cal_plan_requisito_idx');
            $table->foreign('id_requisito', 'cal_plan_requisito_fk')
                ->references('id_requisito')->on('calidad.requisito')->restrictOnDelete();
            $table->foreign('id_user_responsable', 'cal_plan_user_responsable_fk')
                ->references('id')->on('public.users')->nullOnDelete();
        });

        Schema::table('calidad.accion_mejora', function (Blueprint $table) {
            $table->bigInteger('id_user_responsable')->nullable();
            $table->foreign('id_user_responsable', 'cal_accion_user_responsable_fk')
                ->references('id')->on('public.users')->nullOnDelete();
        });

        DB::statement('ALTER TABLE calidad.plan_mejora ADD CONSTRAINT cal_plan_origen_ck CHECK (id_indicador IS NOT NULL OR id_estandar IS NOT NULL OR id_requisito IS NOT NULL)');
    }

    private function revertPlanes(): void
    {
        DB::statement('ALTER TABLE calidad.plan_mejora DROP CONSTRAINT IF EXISTS cal_plan_origen_ck');

        Schema::table('calidad.accion_mejora', function (Blueprint $table) {
            $table->dropForeign('cal_accion_user_responsable_fk');
            $table->dropColumn('id_user_responsable');
        });

        DB::statement('DROP INDEX IF EXISTS calidad.cal_plan_requisito_idx');

        Schema::table('calidad.plan_mejora', function (Blueprint $table) {
            $table->dropForeign('cal_plan_requisito_fk');
            $table->dropForeign('cal_plan_user_responsable_fk');
            $table->dropColumn(['id_requisito', 'id_user_responsable', 'hallazgo', 'verificacion_eficacia']);
        });

        DB::statement('ALTER TABLE calidad.plan_mejora ADD CONSTRAINT cal_plan_origen_ck CHECK (id_indicador IS NOT NULL OR id_estandar IS NOT NULL)');
        DB::statement('ALTER TABLE calidad.accion_mejora ALTER COLUMN id_responsable SET NOT NULL');
        DB::statement('ALTER TABLE calidad.plan_mejora ALTER COLUMN id_responsable SET NOT NULL');
    }
};
