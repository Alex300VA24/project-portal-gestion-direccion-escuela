<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seguimiento_estudiante.acceso_historial', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->unsignedBigInteger('cuenta');
            $tabla->unsignedBigInteger('actor');
            $tabla->unsignedInteger('revision');
            $tabla->string('operacion');
            $tabla->unsignedBigInteger('persona_anterior')->nullable();
            $tabla->unsignedBigInteger('persona')->nullable();
            $tabla->unsignedBigInteger('escuela')->nullable();
            $tabla->unsignedBigInteger('periodo')->nullable();
            $tabla->text('motivo');
            $tabla->timestampTz('registrado_en')->useCurrent();
            $tabla->unique(['cuenta', 'revision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seguimiento_estudiante.acceso_historial');
    }
};
