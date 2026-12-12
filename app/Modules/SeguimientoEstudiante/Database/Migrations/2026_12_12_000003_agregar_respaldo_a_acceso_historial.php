<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seguimiento_estudiante.acceso_historial', function (Blueprint $tabla) {
            $tabla->text('respaldo')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('seguimiento_estudiante.acceso_historial', function (Blueprint $tabla) {
            $tabla->dropColumn('respaldo');
        });
    }
};
