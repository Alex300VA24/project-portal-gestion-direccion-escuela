<?php

namespace App\Modules\Calidad\Services;

use Illuminate\Support\Facades\DB;

/** Registro append-only de cambios (`calidad.auditoria_cambio`). Usar dentro de la misma transacción del cambio. */
final class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function record(string $entity, string|int $id, string $action, ?array $before, ?array $after, ?int $userId): void
    {
        DB::table('calidad.auditoria_cambio')->insert([
            'entidad' => $entity,
            'id_registro' => (string) $id,
            'accion' => $action,
            'id_user' => $userId,
            'ip' => request()?->ip(),
            'antes' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
            'despues' => $after === null ? null : json_encode($after, JSON_UNESCAPED_UNICODE),
        ]);
    }
}
