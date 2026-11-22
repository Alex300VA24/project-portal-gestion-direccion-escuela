<?php

namespace App\Modules\Calidad\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Evidencias de acreditación: archivos en disco privado (nunca en /public) o enlaces externos.
 * Cada archivo se identifica por su hash SHA-256 (trazabilidad y detección de duplicados) y su
 * acceso depende del nivel `permiso_acceso` y de los permisos del usuario.
 */
final class EvidenceService
{
    public const MAX_KB = 10240;

    public const EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'png', 'jpg', 'jpeg', 'txt'];

    public const DISK = 'local';

    public function __construct(
        private readonly FrameworkService $frameworks,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Evidencias visibles para el usuario (las de nivel comité o restringido se ocultan a quien no tenga acceso).
     *
     * @param  array{q?: ?string, estado?: ?string, requisito?: ?int}  $filters
     * @return Collection<int, object>
     */
    public function list(?User $user, array $filters = []): Collection
    {
        if (! $this->frameworks->ready()) {
            return collect();
        }

        try {
            $rows = DB::table('calidad.evidencia_acreditacion as e')
                ->leftJoin('public.users as u', 'u.id', '=', 'e.id_responsable')
                ->leftJoin('core.periodo_academico as p', 'p.id_periodo', '=', 'e.id_periodo')
                ->when(! empty($filters['estado']), fn ($query) => $query->where('e.estado_validacion', $filters['estado']))
                ->when(! empty($filters['requisito']), fn ($query) => $query->whereExists(
                    fn ($sub) => $sub->selectRaw('1')->from('calidad.requisito_evidencia as re')
                        ->whereColumn('re.id_evidencia_acred', 'e.id_evidencia_acred')->where('re.id_requisito', $filters['requisito']),
                ))
                ->orderByDesc('e.creado_en')
                ->select(['e.*', 'u.name as responsable', 'p.codigo as periodo'])
                ->selectRaw('(SELECT count(*) FROM calidad.requisito_evidencia re WHERE re.id_evidencia_acred = e.id_evidencia_acred) AS n_vinculos')
                ->get();
        } catch (Throwable) {
            return collect();
        }

        $needle = mb_strtolower(trim((string) ($filters['q'] ?? '')));

        return $rows
            ->filter(fn (object $row): bool => $this->canAccess($row, $user))
            ->when($needle !== '', fn (Collection $items) => $items->filter(fn (object $row): bool => str_contains(mb_strtolower($row->titulo.' '.($row->fuente ?? '').' '.($row->nombre_original ?? '')), $needle)))
            ->values();
    }

    public function find(int $id): ?object
    {
        try {
            return DB::table('calidad.evidencia_acreditacion')->where('id_evidencia_acred', $id)->first();
        } catch (Throwable) {
            return null;
        }
    }

    public function canAccess(object $evidence, ?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        $isOwner = $evidence->id_responsable !== null && (int) $evidence->id_responsable === (int) $user->getKey();

        return match ($evidence->permiso_acceso) {
            'restringido' => $isOwner || $user->can('calidad.validar-evidencias'),
            'comite' => $isOwner || $user->can('calidad.validar-evidencias') || $user->can('calidad.aprobar-vinculos') || $user->can('calidad.evaluar-requisitos'),
            default => true,
        };
    }

    /**
     * @param  array{titulo: string, descripcion?: ?string, fuente?: ?string, vigente_desde?: ?string, vigente_hasta?: ?string, id_periodo?: ?int, permiso_acceso?: ?string, url_externa?: ?string}  $meta
     */
    public function store(array $meta, ?UploadedFile $file, ?int $userId): int
    {
        $url = isset($meta['url_externa']) ? trim((string) $meta['url_externa']) : '';

        if ($file === null && $url === '') {
            throw ValidationException::withMessages(['archivo' => 'Adjunte un archivo o indique un enlace.']);
        }

        if ($file !== null && $url !== '') {
            throw ValidationException::withMessages(['archivo' => 'Elija archivo o enlace, no ambos.']);
        }

        if ($url !== '' && preg_match('~^https?://~i', $url) !== 1) {
            throw ValidationException::withMessages(['url_externa' => 'El enlace debe comenzar con http:// o https://.']);
        }

        $hash = null;
        $stored = [];

        if ($file !== null) {
            $extension = strtolower($file->getClientOriginalExtension());

            if (! in_array($extension, self::EXTENSIONS, true)) {
                throw ValidationException::withMessages(['archivo' => 'Formato no permitido. Use: '.implode(', ', self::EXTENSIONS).'.']);
            }

            $hash = hash_file('sha256', $file->getRealPath());
            $duplicate = DB::table('calidad.evidencia_acreditacion')->where('hash_sha256', $hash)->value('id_evidencia_acred');

            if ($duplicate !== null) {
                throw ValidationException::withMessages(['archivo' => "Este archivo ya fue cargado como evidencia #{$duplicate}. Vincule esa evidencia en lugar de duplicarla."]);
            }

            $path = Storage::disk(self::DISK)->putFileAs('calidad/evidencias/'.now()->format('Y'), $file, Str::uuid()->toString().'.'.$extension);

            if ($path === false) {
                throw ValidationException::withMessages(['archivo' => 'No se pudo guardar el archivo. Intente de nuevo.']);
            }

            $stored = [
                'ruta_privada' => $path,
                'nombre_original' => Str::limit(preg_replace('/[\x00-\x1F\x7F]/u', '', $file->getClientOriginalName()) ?? 'archivo', 250, ''),
                'tipo_mime' => $file->getMimeType() ?? 'application/octet-stream',
                'tamano_bytes' => $file->getSize(),
                'hash_sha256' => $hash,
            ];
        }

        try {
            return DB::transaction(function () use ($meta, $url, $stored, $userId): int {
                $row = [
                    'titulo' => trim($meta['titulo']),
                    'descripcion' => $meta['descripcion'] ?? null,
                    'tipo_fuente' => $stored === [] ? 'url' : 'archivo',
                    'url_externa' => $stored === [] ? $url : null,
                    'fuente' => $meta['fuente'] ?? null,
                    'vigente_desde' => $meta['vigente_desde'] ?? null,
                    'vigente_hasta' => $meta['vigente_hasta'] ?? null,
                    'id_periodo' => $meta['id_periodo'] ?? null,
                    'permiso_acceso' => $meta['permiso_acceso'] ?? 'institucional',
                    'id_responsable' => $userId,
                    'estado_validacion' => 'pendiente',
                    ...$stored,
                ];
                $id = (int) DB::table('calidad.evidencia_acreditacion')->insertGetId($row, 'id_evidencia_acred');
                $this->audit->record('evidencia_acreditacion', $id, 'cargar', null, array_diff_key($row, ['ruta_privada' => 1]), $userId);

                return $id;
            });
        } catch (Throwable $exception) {
            if (isset($stored['ruta_privada'])) {
                Storage::disk(self::DISK)->delete($stored['ruta_privada']); // no dejar archivos huérfanos
            }

            throw $exception;
        }
    }

    public function validate(int $id, string $decision, ?string $note, ?int $userId): void
    {
        $state = match ($decision) {
            'validar' => 'validada',
            'observar' => 'observada',
            'rechazar' => 'rechazada',
            default => throw ValidationException::withMessages(['decision' => 'Decisión no válida.']),
        };

        if ($state !== 'validada' && trim((string) $note) === '') {
            throw ValidationException::withMessages(['nota' => 'Indique el motivo para observar o rechazar la evidencia.']);
        }

        DB::transaction(function () use ($id, $state, $note, $userId): void {
            $row = DB::table('calidad.evidencia_acreditacion')->where('id_evidencia_acred', $id)->lockForUpdate()->first();

            if ($row === null) {
                throw ValidationException::withMessages(['id_evidencia_acred' => 'La evidencia no existe.']);
            }

            $changes = ['estado_validacion' => $state, 'validado_por' => $userId, 'validado_en' => now()];
            DB::table('calidad.evidencia_acreditacion')->where('id_evidencia_acred', $id)->update($changes);
            $this->audit->record('evidencia_acreditacion', $id, 'validar:'.$state, ['estado_validacion' => $row->estado_validacion], [...$changes, 'nota' => $note], $userId);
        });
    }
}
