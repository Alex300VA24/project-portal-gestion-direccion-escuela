<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // alumno dueño de la nota
            $table->string('curso', 150);
            $table->unsignedTinyInteger('ciclo')->nullable();
            $table->string('periodo', 10);                                  // formato 2026-II
            $table->decimal('nota', 4, 2);                                  // escala vigesimal 0–20
            $table->string('observacion', 255)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'curso', 'periodo']);
            $table->index('periodo');
            $table->index('curso');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notas');
    }
};
