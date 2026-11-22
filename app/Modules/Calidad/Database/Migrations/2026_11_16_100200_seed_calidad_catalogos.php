<?php

use App\Modules\Calidad\Database\Seeders\CalidadCatalogSeeder;
use App\Modules\Calidad\Database\Seeders\CalidadPermissionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

/**
 * Siembra los catálogos de los tres marcos y los permisos del módulo.
 * Es idempotente: solo inserta lo que falta, nunca sobrescribe validaciones humanas.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        (new CalidadCatalogSeeder)->run();

        if (Schema::hasTable('permissions')) {
            (new CalidadPermissionSeeder)->run();
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $protegidos = [
            'calidad.medicion_indicador' => DB::table('calidad.medicion_indicador')->whereNotNull('id_indicador_version')->count(),
            'calidad.evaluacion_requisito' => DB::table('calidad.evaluacion_requisito')->count(),
            'calidad.requisito_evidencia' => DB::table('calidad.requisito_evidencia')->count(),
            'calidad.plan_mejora (con requisito)' => DB::table('calidad.plan_mejora')->whereNotNull('id_requisito')->count(),
        ];

        foreach ($protegidos as $tabla => $total) {
            if ($total > 0) {
                throw new RuntimeException("No se puede revertir la siembra: {$tabla} tiene {$total} fila(s) cargadas por personas. Expórtelas o elimínelas explícitamente antes.");
            }
        }

        DB::table('calidad.pendiente_validacion')->delete();
        DB::table('calidad.documento_proceso')->delete();
        DB::table('calidad.requisito_indicador')->delete();
        DB::table('calidad.requisito')->whereNotNull('id_padre')->delete();
        DB::table('calidad.requisito')->delete();
        DB::table('calidad.indicador')->whereNotNull('id_marco_origen')->delete();
        DB::table('calidad.proceso')->whereNotNull('id_marco')->delete();
        DB::table('calidad.version_marco')->delete();
        DB::table('calidad.marco_calidad')->delete();

        if (Schema::hasTable('permissions')) {
            Permission::where('name', 'like', 'calidad.%')->get()->each->delete();
        }
    }
};
