<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notas', function (Blueprint $table) {
            // pendiente | validada | observada  (revisión del profesor)
            $table->string('estado', 12)->default('pendiente')->after('observacion')->index();
            $table->foreignId('revisado_por')->nullable()->after('estado')->constrained('users')->nullOnDelete();
            $table->timestamp('revisado_at')->nullable()->after('revisado_por');
            $table->string('comentario_profesor', 255)->nullable()->after('revisado_at');
        });
    }

    public function down(): void
    {
        Schema::table('notas', function (Blueprint $table) {
            $table->dropForeign(['revisado_por']);
            $table->dropIndex(['estado']);
            $table->dropColumn(['estado', 'revisado_por', 'revisado_at', 'comentario_profesor']);
        });
    }
};
