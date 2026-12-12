<?php

use Dompdf\Dompdf;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\GestionHorarios\SedesFixture;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || ! str_starts_with((string) getenv('DB_DATABASE'), 'horarios_sedes_test_')) {
    throw new RuntimeException('Requiere una base aislada de sedes.');
}
$fixture = SedesFixture::crear();
$extra = [];
if (in_array('--flujo', $argv, true)) {
    $db = DB::connection();
    $plan = $db->table('core.plan_estudios')->where('id_plan', $fixture['plan'])->first();
    $tag = substr((string) Str::uuid(), 0, 8);
    $persona = $db->table('core.persona')->insertGetId(['tipo_documento' => 'PRUEBA', 'numero_documento' => $tag, 'nombres' => 'Estudiante', 'apellido_paterno' => 'Prueba Valle'], 'id_persona');
    $modalidad = $db->table('core.modalidad_ingreso')->insertGetId(['codigo' => 'PM-'.$tag, 'nombre' => 'Modalidad de prueba', 'activo' => true], 'id_modalidad');
    $estudiante = $db->table('core.estudiante')->insertGetId(['id_persona' => $persona, 'codigo_universitario' => 'EST-'.$tag, 'id_escuela' => $plan->id_escuela, 'id_plan' => $plan->id_plan, 'id_periodo_ingreso' => $fixture['periodos'][0], 'id_modalidad_ingreso' => $modalidad, 'estado' => 'ACTIVO'], 'id_estudiante');
    $db->table('seguridad.usuario')->insert(['correo_institucional' => $fixture['usuarios']['alumno']->email, 'contrasena_hash' => $fixture['usuarios']['alumno']->password, 'id_persona' => $persona, 'estado' => 'ACTIVO']);
    $cursos = $db->table('core.curso_plan')->where('id_plan', $fixture['plan'])->orderBy('id_curso_plan')->pluck('id_curso_plan')->all();
    $curso = $db->table('core.curso_plan')->where('id_curso_plan', $cursos[0])->value('id_curso');
    $db->table('core.curso')->where('id_curso', $curso)->update(['horas_practica' => 1, 'horas_laboratorio' => 1]);
    // Configurar recursos antes del dimensionamiento automático de la demanda.
    foreach (['TRUJILLO', 'VALLE_JEQUETEPEQUE'] as $sede) {
        $db->table('core.ambiente')->whereIn('id_ambiente', $db->table('gestion_horarios.ambiente_sede')->where('sede', $sede)->select('id_ambiente'))->whereRaw('upper(tipo) = ?', ['AULA'])->update(['capacidad' => 10]);
        $room = $db->table('core.ambiente')->insertGetId(['codigo' => 'LAB-'.($sede === 'TRUJILLO' ? 'TRUJILLO' : 'VALLE').'-CONTROL', 'nombre' => 'Laboratorio de ensayo', 'tipo' => 'LAB', 'capacidad' => 5, 'estado' => 'ACTIVO'], 'id_ambiente');
        $db->table('gestion_horarios.ambiente_sede')->insert(['id_ambiente' => $room, 'sede' => $sede]);
    }
    // Fuente de demanda real y controlada; el navegador usará el adaptador de Prematrícula.
    $sol = $db->table('prematricula.solicitud_prematricula')->insertGetId(['id_estudiante' => $estudiante, 'id_periodo' => $fixture['periodos'][0], 'estado' => 'ENVIADA', 'enviada_en' => now()], 'id_solicitud');
    $pdf = new Dompdf;
    $pdf->loadHtml('<h1>Solicitud controlada para prueba integral</h1>');
    $pdf->render();
    $bytes = $pdf->output();
    $revision = $db->table('prematricula.revision_solicitud')->insertGetId(['id_solicitud' => $sol, 'motivo' => 'ENVIO', 'numero_revision' => 1, 'codigo_constancia' => 'PRUEBA-'.$tag, 'snapshot' => json_encode(['prueba_controlada' => true, 'cursos' => $cursos]), 'pdf_base64' => base64_encode($bytes), 'pdf_sha256' => hash('sha256', $bytes), 'enviada_en' => now()], 'id_revision');
    $db->table('prematricula.revision_curso')->insert(['id_revision' => $revision, 'id_curso_plan' => $cursos[0], 'preferencia_turno' => 'MANANA']);
    $db->table('prematricula.solicitud_prematricula')->where('id_solicitud', $sol)->update(['id_revision_vigente' => $revision]);
    $extra = ['plan' => $fixture['plan'], 'cursos' => $cursos, 'estudiante' => $estudiante];
}
echo json_encode(['periodo' => $fixture['periodos'][0], 'docente' => $fixture['docente'], 'usuarios' => array_map(fn ($u) => $u->email, $fixture['usuarios']), 'clave' => 'Sedes.Prueba2026!'] + $extra, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
