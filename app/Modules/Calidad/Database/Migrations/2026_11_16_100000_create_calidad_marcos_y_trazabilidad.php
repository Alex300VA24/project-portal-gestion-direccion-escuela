<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marcos de calidad (UNT / ICACIT / SINEACE / EXTRA), versiones normativas, requisitos
 * jerárquicos, trazabilidad indicador–requisito, evidencias, evaluación humana y auditoría.
 *
 * Los actores humanos referencian `public.users` (la cuenta con la que se inicia sesión),
 * no `seguridad.usuario`, que hoy no se alimenta desde el acceso.
 */
return new class extends Migration
{
    private const TABLES = [
        'auditoria_cambio', 'pendiente_validacion', 'documento_proceso', 'evaluacion_requisito',
        'requisito_evidencia', 'evidencia_acreditacion', 'requisito_indicador', 'indicador_variable',
        'indicador_version', 'requisito', 'version_marco', 'marco_calidad',
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        Schema::create('calidad.marco_calidad', function (Blueprint $table) {
            $table->bigIncrements('id_marco');
            $table->string('clave', 20)->unique('cal_marco_clave_uq');
            $table->string('nombre', 160);
            $table->string('tipo', 30);
            $table->text('descripcion')->nullable();
        });

        Schema::create('calidad.version_marco', function (Blueprint $table) {
            $table->bigIncrements('id_version');
            $table->bigInteger('id_marco');
            $table->string('edicion', 140);
            $table->string('norma', 255)->nullable();
            $table->date('fecha_vigencia')->nullable();
            $table->string('url_fuente', 500)->nullable();
            $table->string('estado_verificacion', 30)->default('pendiente_validacion');
            $table->jsonb('alcance_esperado')->nullable();
            $table->text('notas')->nullable();
            $table->unique(['id_marco', 'edicion'], 'cal_version_marco_edicion_uq');
            $table->foreign('id_marco', 'cal_version_marco_fk')
                ->references('id_marco')->on('calidad.marco_calidad')->restrictOnDelete();
        });

        Schema::create('calidad.requisito', function (Blueprint $table) {
            $table->bigIncrements('id_requisito');
            $table->bigInteger('id_version');
            $table->bigInteger('id_padre')->nullable();
            $table->string('codigo', 40);
            $table->string('codigo_oficial', 40)->nullable();
            $table->string('tipo', 30);
            $table->string('nombre', 255);
            $table->text('texto')->nullable();
            $table->text('evidencia_sugerida')->nullable();
            $table->string('cobertura_estimada', 40)->nullable();
            $table->string('fuente', 255);
            $table->string('estado_verificacion', 30)->default('preliminar');
            $table->smallInteger('orden')->default(0);
            $table->unique(['id_version', 'codigo'], 'cal_requisito_version_codigo_uq');
            $table->index('id_padre', 'cal_requisito_padre_idx');
            $table->foreign('id_version', 'cal_requisito_version_fk')
                ->references('id_version')->on('calidad.version_marco')->restrictOnDelete();
            $table->foreign('id_padre', 'cal_requisito_padre_fk')
                ->references('id_requisito')->on('calidad.requisito')->restrictOnDelete();
        });

        Schema::create('calidad.indicador_version', function (Blueprint $table) {
            $table->bigIncrements('id_indicador_version');
            $table->bigInteger('id_indicador');
            $table->smallInteger('version')->default(1);
            $table->string('tipo_calculo', 30)->default('pendiente');
            $table->text('formula_texto')->nullable();
            $table->text('formula_texto_parcial')->nullable();
            $table->string('unidad', 60)->nullable();
            $table->string('estado_validacion', 30)->default('pendiente_validacion');
            $table->string('fuente', 255)->nullable();
            $table->date('vigente_desde')->nullable();
            $table->date('vigente_hasta')->nullable();
            $table->timestampTz('creado_en')->useCurrent();
            $table->unique(['id_indicador', 'version'], 'cal_indicador_version_uq');
            $table->foreign('id_indicador', 'cal_indicador_version_indicador_fk')
                ->references('id_indicador')->on('calidad.indicador')->cascadeOnDelete();
        });

        Schema::create('calidad.indicador_variable', function (Blueprint $table) {
            $table->bigIncrements('id_variable');
            $table->bigInteger('id_indicador');
            $table->string('rol', 20);
            $table->string('codigo_variable', 40);
            $table->text('definicion');
            $table->string('origen_datos', 255)->nullable();
            $table->text('regla_corte')->nullable();
            $table->string('estado_validacion', 30)->default('pendiente_validacion');
            $table->unique(['id_indicador', 'codigo_variable'], 'cal_indicador_variable_uq');
            $table->foreign('id_indicador', 'cal_indicador_variable_indicador_fk')
                ->references('id_indicador')->on('calidad.indicador')->cascadeOnDelete();
        });

        Schema::create('calidad.requisito_indicador', function (Blueprint $table) {
            $table->bigIncrements('id_vinculo');
            $table->bigInteger('id_requisito');
            $table->bigInteger('id_indicador');
            $table->string('relacion', 20);
            $table->text('justificacion');
            $table->string('fuente', 255);
            $table->string('estado_revision', 20)->default('pendiente');
            $table->bigInteger('propuesto_por')->nullable();
            $table->bigInteger('revisado_por')->nullable();
            $table->timestampTz('revisado_en')->nullable();
            $table->timestampTz('creado_en')->useCurrent();
            $table->unique(['id_requisito', 'id_indicador'], 'cal_requisito_indicador_uq');
            $table->index('id_indicador', 'cal_requisito_indicador_indicador_idx');
            $table->foreign('id_requisito', 'cal_requisito_indicador_requisito_fk')
                ->references('id_requisito')->on('calidad.requisito')->cascadeOnDelete();
            $table->foreign('id_indicador', 'cal_requisito_indicador_indicador_fk')
                ->references('id_indicador')->on('calidad.indicador')->cascadeOnDelete();
            $table->foreign('propuesto_por', 'cal_requisito_indicador_propone_fk')
                ->references('id')->on('public.users')->nullOnDelete();
            $table->foreign('revisado_por', 'cal_requisito_indicador_revisa_fk')
                ->references('id')->on('public.users')->nullOnDelete();
        });

        Schema::create('calidad.evidencia_acreditacion', function (Blueprint $table) {
            $table->bigIncrements('id_evidencia_acred');
            $table->string('titulo', 180);
            $table->text('descripcion')->nullable();
            $table->string('tipo_fuente', 10);
            $table->string('ruta_privada', 500)->nullable();
            $table->string('nombre_original', 255)->nullable();
            $table->string('tipo_mime', 120)->nullable();
            $table->bigInteger('tamano_bytes')->nullable();
            $table->string('hash_sha256', 64)->nullable();
            $table->string('url_externa', 500)->nullable();
            $table->string('fuente', 255)->nullable();
            $table->date('vigente_desde')->nullable();
            $table->date('vigente_hasta')->nullable();
            $table->bigInteger('id_periodo')->nullable();
            $table->bigInteger('id_responsable')->nullable();
            $table->string('estado_validacion', 20)->default('pendiente');
            $table->bigInteger('validado_por')->nullable();
            $table->timestampTz('validado_en')->nullable();
            $table->string('permiso_acceso', 20)->default('institucional');
            $table->timestampTz('creado_en')->useCurrent();
            $table->index('id_periodo', 'cal_evidencia_acred_periodo_idx');
            $table->index('hash_sha256', 'cal_evidencia_acred_hash_idx');
            $table->foreign('id_periodo', 'cal_evidencia_acred_periodo_fk')
                ->references('id_periodo')->on('core.periodo_academico')->restrictOnDelete();
            $table->foreign('id_responsable', 'cal_evidencia_acred_responsable_fk')
                ->references('id')->on('public.users')->nullOnDelete();
            $table->foreign('validado_por', 'cal_evidencia_acred_validador_fk')
                ->references('id')->on('public.users')->nullOnDelete();
        });

        Schema::create('calidad.requisito_evidencia', function (Blueprint $table) {
            $table->bigIncrements('id_vinculo_evidencia');
            $table->bigInteger('id_requisito');
            $table->bigInteger('id_evidencia_acred');
            $table->string('pertinencia', 20);
            $table->text('justificacion');
            $table->string('estado_revision', 20)->default('pendiente');
            $table->bigInteger('vinculado_por')->nullable();
            $table->bigInteger('validado_por')->nullable();
            $table->timestampTz('validado_en')->nullable();
            $table->timestampTz('creado_en')->useCurrent();
            $table->unique(['id_requisito', 'id_evidencia_acred'], 'cal_requisito_evidencia_uq');
            $table->index('id_evidencia_acred', 'cal_requisito_evidencia_evidencia_idx');
            $table->foreign('id_requisito', 'cal_requisito_evidencia_requisito_fk')
                ->references('id_requisito')->on('calidad.requisito')->cascadeOnDelete();
            $table->foreign('id_evidencia_acred', 'cal_requisito_evidencia_evidencia_fk')
                ->references('id_evidencia_acred')->on('calidad.evidencia_acreditacion')->cascadeOnDelete();
            $table->foreign('vinculado_por', 'cal_requisito_evidencia_vincula_fk')
                ->references('id')->on('public.users')->nullOnDelete();
            $table->foreign('validado_por', 'cal_requisito_evidencia_valida_fk')
                ->references('id')->on('public.users')->nullOnDelete();
        });

        Schema::create('calidad.evaluacion_requisito', function (Blueprint $table) {
            $table->bigIncrements('id_evaluacion');
            $table->bigInteger('id_requisito');
            $table->bigInteger('id_periodo');
            $table->string('estado', 20);
            $table->text('sustento')->nullable();
            $table->bigInteger('id_evaluador')->nullable();
            $table->timestampTz('evaluado_en')->useCurrent();
            $table->index(['id_requisito', 'id_periodo', 'evaluado_en'], 'cal_evaluacion_requisito_idx');
            $table->foreign('id_requisito', 'cal_evaluacion_requisito_fk')
                ->references('id_requisito')->on('calidad.requisito')->cascadeOnDelete();
            $table->foreign('id_periodo', 'cal_evaluacion_periodo_fk')
                ->references('id_periodo')->on('core.periodo_academico')->restrictOnDelete();
            $table->foreign('id_evaluador', 'cal_evaluacion_evaluador_fk')
                ->references('id')->on('public.users')->nullOnDelete();
        });

        Schema::create('calidad.documento_proceso', function (Blueprint $table) {
            $table->bigIncrements('id_documento');
            $table->bigInteger('id_proceso')->nullable();
            $table->string('codigo', 120)->unique('cal_documento_proceso_codigo_uq');
            $table->string('nombre', 255);
            $table->string('tipo', 20);
            $table->text('descripcion')->nullable();
            $table->string('fuente', 255);
            $table->index('id_proceso', 'cal_documento_proceso_proceso_idx');
            $table->foreign('id_proceso', 'cal_documento_proceso_proceso_fk')
                ->references('id_proceso')->on('calidad.proceso')->nullOnDelete();
        });

        Schema::create('calidad.pendiente_validacion', function (Blueprint $table) {
            $table->bigIncrements('id_pendiente');
            $table->string('codigo', 40)->unique('cal_pendiente_codigo_uq');
            $table->bigInteger('id_version')->nullable();
            $table->string('elemento', 160);
            $table->text('accion');
            $table->string('documento_requerido', 400)->nullable();
            $table->string('prioridad', 10);
            $table->string('estado', 20)->default('abierto');
            $table->foreign('id_version', 'cal_pendiente_version_fk')
                ->references('id_version')->on('calidad.version_marco')->nullOnDelete();
        });

        Schema::create('calidad.auditoria_cambio', function (Blueprint $table) {
            $table->bigIncrements('id_auditoria');
            $table->string('entidad', 60);
            $table->string('id_registro', 60);
            $table->string('accion', 30);
            $table->bigInteger('id_user')->nullable();
            $table->string('ip', 45)->nullable();
            $table->jsonb('antes')->nullable();
            $table->jsonb('despues')->nullable();
            $table->timestampTz('creado_en')->useCurrent();
            $table->index(['entidad', 'id_registro'], 'cal_auditoria_entidad_idx');
            $table->foreign('id_user', 'cal_auditoria_user_fk')
                ->references('id')->on('public.users')->nullOnDelete();
        });

        $this->addChecks();
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::TABLES as $table) {
            Schema::dropIfExists("calidad.{$table}");
        }
    }

    private function addChecks(): void
    {
        $checks = [
            'marco_calidad' => ['cal_marco_clave_ck' => "clave IN ('UNT', 'ICACIT', 'SINEACE', 'EXTRA')"],
            'version_marco' => ['cal_version_marco_estado_ck' => "estado_verificacion IN ('verificado', 'preliminar', 'pendiente_validacion')"],
            'requisito' => [
                'cal_requisito_tipo_ck' => "tipo IN ('criterio', 'estandar', 'atributo', 'evidencia_exigida', 'otro')",
                'cal_requisito_estado_ck' => "estado_verificacion IN ('verificado', 'preliminar', 'pendiente_validacion')",
            ],
            'indicador_version' => [
                'cal_indicador_version_calculo_ck' => "tipo_calculo IN ('razon_porcentual', 'razon', 'conteo', 'cualitativo', 'pendiente')",
                'cal_indicador_version_estado_ck' => "estado_validacion IN ('verificado', 'preliminar', 'propuesto', 'pendiente_validacion')",
            ],
            'indicador_variable' => ['cal_indicador_variable_rol_ck' => "rol IN ('numerador', 'denominador', 'otra')"],
            'requisito_indicador' => [
                'cal_requisito_indicador_relacion_ck' => "relacion IN ('directa', 'parcial', 'contextual')",
                'cal_requisito_indicador_estado_ck' => "estado_revision IN ('pendiente', 'aprobada', 'rechazada')",
            ],
            'evidencia_acreditacion' => [
                'cal_evidencia_acred_tipo_ck' => "tipo_fuente IN ('archivo', 'url')",
                'cal_evidencia_acred_fuente_ck' => "(tipo_fuente = 'archivo' AND ruta_privada IS NOT NULL) OR (tipo_fuente = 'url' AND url_externa IS NOT NULL)",
                'cal_evidencia_acred_estado_ck' => "estado_validacion IN ('pendiente', 'validada', 'observada', 'rechazada')",
                'cal_evidencia_acred_acceso_ck' => "permiso_acceso IN ('institucional', 'comite', 'restringido')",
                'cal_evidencia_acred_vigencia_ck' => 'vigente_hasta IS NULL OR vigente_desde IS NULL OR vigente_hasta >= vigente_desde',
            ],
            'requisito_evidencia' => [
                'cal_requisito_evidencia_pertinencia_ck' => "pertinencia IN ('directa', 'parcial', 'contextual')",
                'cal_requisito_evidencia_estado_ck' => "estado_revision IN ('pendiente', 'aprobada', 'rechazada')",
            ],
            'evaluacion_requisito' => [
                'cal_evaluacion_estado_ck' => "estado IN ('sin_evaluar', 'en_revision', 'cumple', 'cumple_parcial', 'no_cumple', 'no_aplica')",
                'cal_evaluacion_sustento_ck' => "estado = 'sin_evaluar' OR length(btrim(coalesce(sustento, ''))) > 0",
            ],
            'documento_proceso' => ['cal_documento_proceso_tipo_ck' => "tipo IN ('procedimiento', 'formato')"],
            'pendiente_validacion' => [
                'cal_pendiente_prioridad_ck' => "prioridad IN ('Alta', 'Media', 'Baja')",
                'cal_pendiente_estado_ck' => "estado IN ('abierto', 'en_curso', 'resuelto')",
            ],
        ];

        foreach ($checks as $table => $constraints) {
            foreach ($constraints as $name => $expression) {
                DB::statement("ALTER TABLE calidad.{$table} ADD CONSTRAINT {$name} CHECK ({$expression})");
            }
        }
    }
};
