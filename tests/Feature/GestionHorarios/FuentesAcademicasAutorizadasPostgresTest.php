<?php

namespace Tests\Feature\GestionHorarios;

use App\Models\User;
use App\Modules\GestionHorarios\Services\FuentesAcademicasAutorizadas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class FuentesAcademicasAutorizadasPostgresTest extends TestCase
{
    public function test_lectura_academica_informatica_y_rechazo_de_contexto_ajeno(): void
    {
        if (getenv('HORARIOS_27B2_POSTGRES_AISLADO') !== '1') {
            $this->markTestSkipped('Requiere PostgreSQL aislado.');
        }
        config(['database.default' => 'lectura_test', 'database.connections.lectura_test' => ['driver' => 'pgsql', 'host' => '127.0.0.1', 'port' => 55471, 'database' => 'horarios_27b2_test', 'username' => 'horarios_test', 'password' => getenv('HORARIOS_27B2_PASSWORD'), 'charset' => 'utf8', 'prefix' => '', 'search_path' => 'public']]);
        $db = DB::connection();
        if ($db->getDatabaseName() !== 'horarios_27b2_test' || $db->getSchemaBuilder()->hasTable('core.plan_estudios')) {
            throw new \RuntimeException('La base de lectura debe estar vacia.');
        }
        $db->unprepared(file_get_contents(__DIR__.'/soporte/instantanea_27b2.sql'));
        $db->unprepared("INSERT INTO core.plan_estudios VALUES(30,8);INSERT INTO core.curso VALUES(400,'AJENO','Curso ajeno',2,0,0);INSERT INTO core.curso_plan VALUES(404,400,30,1)");
        $u = new class extends User
        {
            public function hasAnyRole(...$roles): bool
            {
                return true;
            }
        };
        $u->forceFill(['id' => 1]);
        $s = new FuentesAcademicasAutorizadas($db);
        $r = $s->consultar($u, 1, 10);
        self::assertSame(['101'], array_map('strval', array_column($r['cursos'], 'id_curso_plan')));
        self::assertFalse($r['ejecutable']);
        $hash = $r['captura']['huella_sha256'];
        $db->table('gestion_horarios.oferta_curso')->where('id_oferta', 11)->update(['estado' => 'PLANIFICADA']);
        self::assertNotSame($hash, $s->consultar($u, 1, 10)['captura']['huella_sha256']);
        $this->expectException(AuthorizationException::class);
        $s->consultar($u, 1, 30);
    }
}
