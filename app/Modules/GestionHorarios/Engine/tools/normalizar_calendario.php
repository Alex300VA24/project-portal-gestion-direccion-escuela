<?php

use App\Modules\GestionHorarios\Services\CalendarioCpSat60 as Grilla;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

// Uso CLI exclusivo; no expuesto como ruta HTTP.
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__, 2).'/Services/CalendarioCpSat60.php';
if (($argv[1] ?? '') === '--self-test') {
    $casos = [
        [[], []],
        [[['08:00','09:40'],['09:50','11:30'],['11:40','13:20']], [8,10,12]],
        [[['07:00','07:30'],['07:30','09:00']], [7,8]],
        [[['07:00','07:59:59']], []],
        [[['12:00','15:00']], [12,14]],
        [[['14:00','15:40'],['15:50','17:30'],['17:40','19:20']], [14,16,18]],
        [[['07:00','20:00']], Grilla::horas()],
    ];
    foreach ($casos as $i => [$entrada, $esperado]) {
        if (Grilla::horasCubiertas($entrada) !== $esperado) { throw new RuntimeException('Caso fallido: '.$i); }
    }
    if (count(Grilla::bloques()) !== 12 || count(Grilla::DIAS) !== 6) { throw new RuntimeException('Grilla inválida'); }
    echo "8 comprobaciones de calendario aprobadas.\n";
    exit;
}
$root = dirname(__DIR__, 5);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$codigo = $argv[1] ?? '--listar';
$modo = $argv[2] ?? '--preview';
if ($codigo === '--listar') {
    foreach (DB::table('core.periodo_academico')->orderByDesc('fecha_inicio')->get(['codigo','estado']) as $p) { echo "$p->codigo\t$p->estado\n"; }
    exit;
}
if (!in_array($modo, ['--preview','--apply'], true) || ($modo === '--apply' && empty($argv[3]))) {
    fwrite(STDERR, "Uso: normalizar_calendario.php CODIGO --preview | CODIGO --apply RUTA_RESPALDO.json\n"); exit(1);
}
try {
    DB::transaction(function () use ($codigo, $modo, $argv) {
        // Impedir cambios concurrentes de los datos de planificación durante la conversión.
        if ($modo === '--apply') {
            DB::statement('LOCK TABLE gestion_horarios.horario, gestion_horarios.propuesta_sedes, gestion_horarios.bloque_horario, gestion_horarios.disponibilidad_docente, gestion_horarios.declaracion_disponibilidad, gestion_horarios.calendario_periodo IN SHARE ROW EXCLUSIVE MODE');
        }
        $periodo = DB::table('core.periodo_academico')->where('codigo', $codigo)->first();
        if (!$periodo) { throw new RuntimeException('Periodo no encontrado.'); }
        $id = (int) $periodo->id_periodo;
        $q = fn ($tabla) => DB::table('gestion_horarios.'.$tabla)->where('id_periodo', $id);
        $bloques = $q('bloque_horario')->orderBy('hora_inicio')->get();
        $franjas = $q('disponibilidad_docente')->get();
        $declaraciones = $q('declaracion_disponibilidad')->get();
        $calendario = $q('calendario_periodo')->first();
        $base = $bloques->map(fn ($b) => [$b->hora_inicio, $b->hora_fin])->all();
        $meta = array_map(fn ($b) => [$b['hora_inicio'], $b['hora_fin']], Grilla::bloques());
        $igual = $base === $meta;
        $config = Grilla::configuracion();
        $actual = $calendario ? json_decode($calendario->configuracion, true, 512, JSON_THROW_ON_ERROR) : null;
        // Comparar JSONB independientemente del orden de sus claves.
        $ordenar = function ($x) use (&$ordenar) { if (is_array($x)) { if (!array_is_list($x)) { ksort($x); } foreach ($x as &$v) { $v = $ordenar($v); } } return $x; };
        if ($igual && $ordenar($actual) === $ordenar($config)) { echo "El periodo ya usa el calendario CP-SAT. Sin cambios.\n"; return; }
        if ($q('horario')->exists() || $q('propuesta_sedes')->exists()) {
            throw new RuntimeException('El periodo tiene horarios o propuestas existentes. No se cambia su grilla para preservar la consulta, validación y exportación históricas. Seleccione un periodo de planificación sin horarios.');
        }
        $map = $bloques->keyBy('id_bloque');
        $intervalo = function ($bid) use ($map) {
            $b = $map->get($bid);
            if (!$b) { throw new RuntimeException('Referencia a bloque inexistente: '.$bid); }
            return [$b->hora_inicio, $b->hora_fin];
        };
        $trujillo = [];
        foreach ($franjas->groupBy(['id_docente','dia_semana']) as $docente => $dias) {
            foreach ($dias as $dia => $registros) {
                if (!in_array($dia, Grilla::DIAS, true)) { throw new RuntimeException('Día histórico incompatible.'); }
                $decs = $registros->pluck('id_declaracion')->filter(fn ($v) => $v !== null)->unique()->values();
                if ($decs->count() > 1) { throw new RuntimeException('Declaraciones inconsistentes.'); }
                foreach (Grilla::horasCubiertas($registros->map(fn ($r) => $intervalo($r->id_bloque))->all()) as $h) {
                    $trujillo[] = ['id_periodo'=>$id,'id_docente'=>$docente,'id_declaracion'=>$decs->first(),'dia_semana'=>$dia,'hora'=>$h];
                }
            }
        }
        $valle = [];
        foreach ($declaraciones as $d) {
            $intervalos = [];
            $claves = json_decode($d->franjas_valle, true, 512, JSON_THROW_ON_ERROR);
            foreach ($claves as $clave) {
                $partes = explode(':', $clave, 2);
                if (count($partes)!==2 || !$d->habilitado_valle || $partes[1]!==$d->dia_valle) { throw new RuntimeException('Franja de Valle inconsistente.'); }
                $intervalos[] = $intervalo($partes[0]);
            }
            $valle[$d->id_declaracion] = ['dia'=>$d->dia_valle,'horas'=>Grilla::horasCubiertas($intervalos),'anterior'=>count($claves)];
        }
        echo "Base: ".DB::connection()->getDatabaseName()." | Periodo: $codigo ($id)\n";
        echo 'Bloques: '.count($bloques)." -> 12; lunes a sábado, receso 13–14.\n";
        echo 'Trujillo: '.count($franjas).' franjas originales -> '.count($trujillo)." horas completas.\n";
        echo 'Valle: '.array_sum(array_column($valle,'anterior')).' franjas originales -> '.array_sum(array_map(fn($v)=>count($v['horas']),$valle))." horas completas.\n";
        echo "Los intervalos parciales NO se marcan automáticamente. Cada docente debe revisar su selección.\n";
        if ($modo === '--preview') { echo "Vista previa: no se modificó la base.\n"; return; }
        $backup = ['base'=>DB::connection()->getDatabaseName(),'periodo'=>$periodo,'bloques'=>$bloques,'disponibilidad_docente'=>$franjas,'declaraciones'=>$declaraciones,'calendario'=>$calendario];
        $json = json_encode($backup, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        $archivo = fopen($argv[3], 'xb');
        if (!$archivo) { throw new RuntimeException('No se pudo crear un respaldo nuevo; no se modifica la base.'); }
        try { if (fwrite($archivo, $json) !== strlen($json) || !fflush($archivo)) { throw new RuntimeException('Respaldo incompleto.'); } } finally { fclose($archivo); }
        if (!$igual) {
            $q('disponibilidad_docente')->delete();
            $q('bloque_horario')->delete();
            DB::table('gestion_horarios.bloque_horario')->insert(array_map(fn($b)=>$b+['id_periodo'=>$id], Grilla::bloques()));
        }
        $ids = $q('bloque_horario')->get()->keyBy(fn($b)=>(int)substr($b->hora_inicio,0,2));
        if (!$igual) {
            foreach ($trujillo as &$r) { $r['id_bloque']=$ids->get($r['hora'])->id_bloque; unset($r['hora']); } unset($r);
            foreach (array_chunk($trujillo, 500) as $lote) { DB::table('gestion_horarios.disponibilidad_docente')->insert($lote); }
        }
        foreach ($valle as $dec => $v) {
            $claves = array_map(fn($h)=>$ids->get($h)->id_bloque.':'.$v['dia'], $v['horas']);
            $q('declaracion_disponibilidad')->where('id_declaracion',$dec)->update(['franjas_valle'=>json_encode($claves,JSON_THROW_ON_ERROR),'version_configuracion'=>DB::raw('version_configuracion + 1')]);
        }
        DB::table('gestion_horarios.calendario_periodo')->updateOrInsert(['id_periodo'=>$id],['configuracion'=>json_encode($config,JSON_THROW_ON_ERROR),'version'=>($calendario?->version ?? 0)+1]);
        echo "Calendario actualizado. Respaldo: {$argv[3]}\n";
    });
} catch (Throwable $e) { fwrite(STDERR, 'No se completó la conversión: '.$e->getMessage()."\n"); exit(1); }
