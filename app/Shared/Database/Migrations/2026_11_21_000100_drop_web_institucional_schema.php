<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Web Institucional se retiró del sistema: elimina su esquema con las 13 tablas
 * y el procedimiento sp_responder_consulta_contacto. Los datos no se recuperan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP SCHEMA IF EXISTS "web_institucional" CASCADE');
    }

    public function down(): void
    {
        // Irreversible: la estructura y los datos del esquema eliminado no se restauran.
    }
};
