<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE VIEW gestion_matriculas.v_nota_para_recepcion AS
            SELECT d.id_detalle, c.id_componente, n.valor
            FROM gestion_matriculas.v_detalle_matricula_no_anulada d
            JOIN gestion_matriculas.componente_evaluacion c ON c.id_seccion = d.id_seccion
            JOIN gestion_matriculas.nota n ON n.id_detalle = d.id_detalle AND n.id_componente = c.id_componente');
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS gestion_matriculas.v_nota_para_recepcion');
    }
};
