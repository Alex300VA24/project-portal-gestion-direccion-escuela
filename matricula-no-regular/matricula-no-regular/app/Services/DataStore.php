<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Almacén de datos basado en un archivo JSON (storage/app/data/state.json).
 * No requiere base de datos ni migraciones. La primera vez se carga desde
 * database/data/seed.json (generado a partir del reporte de 3.ª matrícula).
 */
class DataStore
{
    public const CATEGORIAS = ['Académico', 'Personal', 'Administrativo'];

    public const MOTIVOS = ['Bajo rendimiento', 'Inasistencias', 'Cruce de horarios', 'Fallo en prerrequisitos', 'Motivos laborales', 'Motivos personales', 'Salud', 'Sin definir'];

    public const ESTADOS = ['Riesgo alto', 'En seguimiento', 'Sin contacto', 'Regularizado'];

    private array $state;

    private string $path;

    public function __construct()
    {
        $this->path = storage_path('app/data/state.json');
        $this->load();
    }

    private function load(): void
    {
        if (is_file($this->path)) {
            $this->state = json_decode(file_get_contents($this->path), true) ?: [];
            if ($this->state) {
                return;
            }
        }
        $this->state = $this->seed();
        $this->save();
    }

    private function seed(): array
    {
        $seed = json_decode(file_get_contents(database_path('data/seed.json')), true);
        $now = now()->subHours(2)->toDateTimeString();
        $entries = [];
        foreach ($seed['cases'] as $i => $c) {
            $entries[] = [
                'id' => $i + 1,
                'caso_id' => $c['id'],
                'codigo' => $c['codigo'],
                'curso' => $c['curso'],
                'categoria' => 'Administrativo',
                'motivo' => 'Sin definir',
                'titulo' => 'Matrícula en 3.ª vez registrada',
                'observacion' => 'El estudiante figura en el reporte de matriculados en 3.ª vez del periodo '.$c['periodo'].'. Es su última oportunidad de aprobar el curso.',
                'acuerdo' => null,
                'fecha_seguimiento' => null,
                'fuente' => 'Reporte de matriculados en 3.ª vez',
                'autor' => 'Sistema',
                'auto' => true,
                'created_at' => $now,
            ];
        }

        return [
            'settings' => [
                'director' => 'Edwin Raúl Mendoza Torres',
                'cargo' => 'Director de Escuela',
                'escuela' => 'Escuela Profesional de Ingeniería Informática',
                'facultad' => 'Facultad de Ciencias Físicas y Matemáticas',
                'universidad' => 'Universidad Nacional de Trujillo',
                'sede' => 'Sede Trujillo',
                'periodo' => '2026-II',
                'umbral' => 2,
                'dias_alerta' => 7,
            ],
            'students' => $seed['students'],
            'cases' => $seed['cases'],
            'entries' => $entries,
            'malla' => $seed['malla'],
            'dismissed' => [],
            'seq' => ['caso' => count($seed['cases']), 'entry' => count($entries)],
        ];
    }

    private function save(): void
    {
        @mkdir(dirname($this->path), 0775, true);
        file_put_contents($this->path, json_encode($this->state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }

    public function reset(): void
    {
        $this->state = $this->seed();
        $this->save();
    }

    // ---------- Configuración ----------
    public function settings(): array
    {
        return $this->state['settings'];
    }

    public function updateSettings(array $d): void
    {
        $this->state['settings'] = array_merge($this->state['settings'], $d);
        $this->save();
    }

    public function malla(): array
    {
        return $this->state['malla'];
    }

    public function cursos(): array
    {
        $out = [];
        foreach ($this->state['malla'] as $ciclo => $list) {
            foreach ($list as $c) {
                $out[] = ['curso' => $c, 'ciclo' => (int) $ciclo];
            }
        }

        return $out;
    }

    // ---------- Alumnos y casos ----------
    public function students(): array
    {
        return $this->state['students'];
    }

    public function student(string $codigo): ?array
    {
        foreach ($this->state['students'] as $s) {
            if ($s['codigo'] === $codigo) {
                return $s;
            }
        }

        return null;
    }

    public function cases(): array
    {
        $students = collect($this->state['students'])->keyBy('codigo');

        return collect($this->state['cases'])->map(function ($c) use ($students) {
            $s = $students[$c['codigo']] ?? ['nombre' => $c['codigo'], 'curricula' => ''];
            $c['nombre'] = $s['nombre'];
            $c['curricula'] = $s['curricula'];
            $c['entradas'] = collect($this->state['entries'])->where('caso_id', $c['id'])->where('auto', false)->count();

            return $c;
        })->values()->all();
    }

    public function casesOf(string $codigo): array
    {
        return array_values(array_filter($this->cases(), fn ($c) => $c['codigo'] === $codigo));
    }

    public function caso(int $id): ?array
    {
        foreach ($this->cases() as $c) {
            if ($c['id'] === $id) {
                return $c;
            }
        }

        return null;
    }

    public function addCase(array $d): array
    {
        $codigo = trim($d['codigo']);
        if (! $this->student($codigo)) {
            $this->state['students'][] = [
                'codigo' => $codigo,
                'nombre' => Str::title(Str::lower(trim($d['nombre']))),
                'curricula' => $d['curricula'] ?? 'Ingeniería Informática 2018',
                'email' => $d['email'] ?? null,
                'telefono' => $d['telefono'] ?? null,
            ];
        }
        $id = ++$this->state['seq']['caso'];
        $case = [
            'id' => $id, 'codigo' => $codigo, 'curso' => $d['curso'], 'ciclo' => (int) $d['ciclo'],
            'tipo' => 'ES', 'creditos' => null, 'grupo' => $d['grupo'] ?? 1,
            'veces' => (int) $d['veces'], 'periodo' => $this->state['settings']['periodo'],
            'motivo' => $d['motivo'], 'estado' => $d['veces'] >= 3 ? 'Riesgo alto' : 'En seguimiento',
        ];
        $this->state['cases'][] = $case;
        $this->save();
        $this->addEntry([
            'caso_id' => $id, 'categoria' => 'Administrativo', 'motivo' => $d['motivo'],
            'titulo' => 'Alumno registrado en matrícula no regular',
            'observacion' => 'Se registra a '.$d['nombre'].' en '.$d['curso'].' ('.$d['veces'].'.ª matrícula).',
            'acuerdo' => null, 'fecha_seguimiento' => null, 'fuente' => 'Registro manual',
        ], true);

        return $case;
    }

    public function updateCase(int $id, array $d): void
    {
        foreach ($this->state['cases'] as &$c) {
            if ($c['id'] === $id) {
                $c = array_merge($c, array_intersect_key($d, array_flip(['estado', 'motivo', 'veces'])));
            }
        }
        $this->save();
    }

    public function deleteCase(int $id): void
    {
        $this->state['cases'] = array_values(array_filter($this->state['cases'], fn ($c) => $c['id'] !== $id));
        $this->state['entries'] = array_values(array_filter($this->state['entries'], fn ($e) => $e['caso_id'] !== $id));
        $codes = array_column($this->state['cases'], 'codigo');
        $this->state['students'] = array_values(array_filter($this->state['students'], fn ($s) => in_array($s['codigo'], $codes)));
        $this->save();
    }

    // ---------- Bitácora ----------
    public function entries(string $codigo, ?string $categoria = null): array
    {
        return collect($this->state['entries'])
            ->where('codigo', $codigo)
            ->when($categoria, fn ($c) => $c->where('categoria', $categoria))
            ->sortByDesc(fn ($e) => $e['created_at'].str_pad($e['id'], 6, '0', STR_PAD_LEFT))
            ->values()->all();
    }

    public function allEntries(): array
    {
        return $this->state['entries'];
    }

    public function addEntry(array $d, bool $auto = false): array
    {
        $caso = $this->caso((int) $d['caso_id']);
        $entry = [
            'id' => ++$this->state['seq']['entry'],
            'caso_id' => $caso['id'], 'codigo' => $caso['codigo'], 'curso' => $caso['curso'],
            'categoria' => $d['categoria'], 'motivo' => $d['motivo'] ?? 'Sin definir',
            'titulo' => $d['titulo'], 'observacion' => $d['observacion'],
            'acuerdo' => $d['acuerdo'] ?: null, 'fecha_seguimiento' => $d['fecha_seguimiento'] ?: null,
            'fuente' => $d['fuente'] ?: null,
            'autor' => $auto ? 'Sistema' : $this->state['settings']['director'],
            'auto' => $auto, 'created_at' => now()->toDateTimeString(),
        ];
        $this->state['entries'][] = $entry;
        // Si la entrada define un motivo concreto, se refleja en el caso.
        if (! $auto && $entry['motivo'] !== 'Sin definir') {
            foreach ($this->state['cases'] as &$c) {
                if ($c['id'] === $caso['id']) {
                    $c['motivo'] = $entry['motivo'];
                }
            }
            unset($c);
        }
        if (! $auto && $caso['estado'] === 'Sin contacto') {
            foreach ($this->state['cases'] as &$c) {
                if ($c['id'] === $caso['id']) {
                    $c['estado'] = 'En seguimiento';
                }
            }
            unset($c);
        }
        $this->save();

        return $entry;
    }

    public function deleteEntry(int $id): void
    {
        $this->state['entries'] = array_values(array_filter($this->state['entries'], fn ($e) => $e['id'] !== $id));
        $this->save();
    }

    // ---------- Alertas ----------
    public function alerts(): array
    {
        $dismissed = $this->state['dismissed'];
        $alerts = [];
        $hoy = Carbon::today();
        $limite = $hoy->copy()->addDays((int) $this->state['settings']['dias_alerta']);
        foreach ($this->cases() as $c) {
            if ($c['estado'] === 'Regularizado') {
                continue;
            }
            if ($c['entradas'] === 0) {
                $alerts[] = ['key' => "sin-seg-{$c['id']}", 'prioridad' => 'alta', 'codigo' => $c['codigo'],
                    'titulo' => 'Sin seguimiento registrado',
                    'detalle' => "{$c['nombre']} · {$c['curso']} ({$c['veces']}.ª matrícula)"];
            }
            if ($c['estado'] === 'Sin contacto') {
                $alerts[] = ['key' => "sin-cont-{$c['id']}", 'prioridad' => 'media', 'codigo' => $c['codigo'],
                    'titulo' => 'Estudiante sin contacto',
                    'detalle' => "No se logró contactar a {$c['nombre']}"];
            }
        }
        foreach ($this->state['entries'] as $e) {
            if (! $e['fecha_seguimiento']) {
                continue;
            }
            $f = Carbon::parse($e['fecha_seguimiento']);
            if ($f->lte($limite)) {
                $alerts[] = ['key' => "rev-{$e['id']}", 'prioridad' => $f->lt($hoy) ? 'alta' : 'media', 'codigo' => $e['codigo'],
                    'titulo' => $f->lt($hoy) ? 'Revisión vencida' : 'Revisión próxima',
                    'detalle' => ($this->student($e['codigo'])['nombre'] ?? '').' · '.$f->translatedFormat('d M Y')];
            }
        }
        $alerts = array_values(array_filter($alerts, fn ($a) => ! in_array($a['key'], $dismissed)));
        usort($alerts, fn ($a, $b) => ($a['prioridad'] === 'alta' ? 0 : 1) <=> ($b['prioridad'] === 'alta' ? 0 : 1));

        return $alerts;
    }

    public function dismissAlert(string $key): void
    {
        $this->state['dismissed'][] = $key;
        $this->save();
    }

    // ---------- Estadísticas ----------
    public function porCurso(array $cases): array
    {
        $tot = max(count($cases), 1);

        return collect($cases)->groupBy('curso')->map(fn ($g, $curso) => [
            'curso' => $curso, 'ciclo' => $g[0]['ciclo'], 'casos' => $g->count(),
            'indice' => round($g->count() / $tot * 100, 1),
            'regularizados' => $g->where('estado', 'Regularizado')->count(),
        ])->sortByDesc('casos')->values()->all();
    }
}
