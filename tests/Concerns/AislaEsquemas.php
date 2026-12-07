<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Deja un esquema vacío para que la prueba cree sus propias tablas simuladas.
 *
 * SQLite: adjunta una base en memoria con ese nombre.
 * PostgreSQL: elimina y recrea el esquema. Debe usarse con RefreshDatabase o
 * DatabaseTransactions, porque el DDL de PostgreSQL es transaccional y el
 * ROLLBACK de la prueba restituye el esquema real.
 */
trait AislaEsquemas
{
    protected function aislarEsquema(string $esquema): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("DROP SCHEMA IF EXISTS \"{$esquema}\" CASCADE");
            DB::statement("CREATE SCHEMA \"{$esquema}\"");

            return;
        }

        DB::statement("ATTACH DATABASE ':memory:' AS {$esquema}");
    }
}
