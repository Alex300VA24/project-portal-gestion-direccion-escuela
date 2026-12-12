<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        DB::statement('CREATE TABLE gestion_horarios.prioridad_docente_revision (version BIGINT PRIMARY KEY CHECK (version > 0), orden JSONB NOT NULL CHECK (jsonb_typeof(orden) = \'array\'), actor TEXT NOT NULL, creado_en TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP)');
    }
    public function down(): void { DB::statement('DROP TABLE gestion_horarios.prioridad_docente_revision'); }
};
