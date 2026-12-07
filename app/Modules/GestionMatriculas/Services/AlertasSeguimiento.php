<?php

namespace App\Modules\GestionMatriculas\Services;

use App\Modules\GestionMatriculas\Support\Catalogos;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Alertas del seguimiento. No se guardan: se calculan de los casos y de la bitácora cada vez, y solo
 * se recuerda cuáles descartó el usuario.
 */
final class AlertasSeguimiento
{
    public function __construct(private readonly CasosNoRegulares $casos) {}

    /**
     * @return list<array{clave: string, prioridad: string, codigo: string, titulo: string, detalle: string}>
     */
    public function pendientes(?int $idPeriodo = null): array
    {
        $descartadas = DB::table('gestion_matriculas.alerta_descartada')->pluck('clave')->all();
        $hoy = CarbonImmutable::today();
        $limite = $hoy->addDays(Catalogos::DIAS_ALERTA);
        $casos = $this->casos->listar(['periodo' => $idPeriodo])->where('estado', '!=', 'Regularizado');
        $alertas = [];

        foreach ($casos as $caso) {
            if ((int) $caso->entradas === 0) {
                $alertas[] = ['clave' => "sin-seg-{$caso->id_caso}", 'prioridad' => 'alta', 'codigo' => $caso->codigo,
                    'titulo' => 'Sin seguimiento registrado', 'detalle' => "{$caso->nombre} · {$caso->curso} ({$caso->veces}.ª matrícula)"];
            }
            if ($caso->estado === 'Sin contacto') {
                $alertas[] = ['clave' => "sin-cont-{$caso->id_caso}", 'prioridad' => 'media', 'codigo' => $caso->codigo,
                    'titulo' => 'Estudiante sin contacto', 'detalle' => "No se logró contactar a {$caso->nombre}"];
            }
        }

        $porCaso = $casos->keyBy('id_caso');
        $revisiones = DB::table('gestion_matriculas.bitacora_caso')
            ->whereIn('id_caso', $porCaso->keys())
            ->whereNotNull('fecha_seguimiento')->where('fecha_seguimiento', '<=', $limite->toDateString())
            ->get(['id_entrada', 'id_caso', 'fecha_seguimiento']);
        foreach ($revisiones as $r) {
            $caso = $porCaso[$r->id_caso];
            $fecha = CarbonImmutable::parse($r->fecha_seguimiento);
            $vencida = $fecha->lt($hoy);
            $alertas[] = ['clave' => "rev-{$r->id_entrada}", 'prioridad' => $vencida ? 'alta' : 'media', 'codigo' => $caso->codigo,
                'titulo' => $vencida ? 'Revisión vencida' : 'Revisión próxima', 'detalle' => "{$caso->nombre} · {$fecha->format('d/m/Y')}"];
        }

        $alertas = array_values(array_filter($alertas, fn ($a) => ! in_array($a['clave'], $descartadas, true)));
        usort($alertas, fn ($a, $b) => ($a['prioridad'] === 'alta' ? 0 : 1) <=> ($b['prioridad'] === 'alta' ? 0 : 1));

        return $alertas;
    }

    public function descartar(string $clave, int $idUsuario): void
    {
        DB::table('gestion_matriculas.alerta_descartada')->updateOrInsert(['clave' => $clave], ['id_usuario' => $idUsuario, 'descartada_en' => now()]);
    }
}
