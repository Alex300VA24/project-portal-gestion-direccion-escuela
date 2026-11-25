<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cursos que cada profesor revisa (el nombre coincide con la malla del proyecto).
        Schema::create('curso_profesor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('curso', 150);
            $table->timestamps();

            $table->unique(['user_id', 'curso']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curso_profesor');
    }
};
