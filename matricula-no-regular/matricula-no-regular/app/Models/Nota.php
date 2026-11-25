<?php

namespace App\Models;

use App\Services\DataStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Nota extends Model
{
    /** Nota mínima aprobatoria (escala vigesimal): 14. */
    public const APROBATORIA = 14;

    public const PENDIENTE = 'pendiente';

    public const VALIDADA = 'validada';

    public const OBSERVADA = 'observada';

    public const ESTADOS = [self::PENDIENTE, self::VALIDADA, self::OBSERVADA];

    // Los campos de revisión (estado, revisado_*, comentario_profesor) no son asignables en masa.
    protected $fillable = ['user_id', 'curso', 'ciclo', 'periodo', 'nota', 'observacion'];

    protected function casts(): array
    {
        return ['nota' => 'float', 'ciclo' => 'integer', 'revisado_at' => 'datetime'];
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }

    public function aprobada(): bool
    {
        return $this->nota >= self::APROBATORIA;
    }

    public function validada(): bool
    {
        return $this->estado === self::VALIDADA;
    }

    /** Clase de chip (CSS existente) según el estado de revisión. */
    public function estadoChip(): string
    {
        return match ($this->estado) {
            self::VALIDADA => 'reg',
            self::OBSERVADA => 'alto',
            default => 'seg',
        };
    }

    /** Ciclo del curso según la malla del proyecto (DataStore). */
    public static function cicloDe(string $curso): ?int
    {
        foreach (app(DataStore::class)->cursos() as $c) {
            if ($c['curso'] === $curso) {
                return $c['ciclo'];
            }
        }

        return null;
    }

    /** Filtros opcionales: alumno (id), curso, periodo y estado de revisión. */
    public function scopeFiltrar(Builder $q, array $f): Builder
    {
        return $q
            ->when(! empty($f['alumno']), fn ($q) => $q->where('user_id', $f['alumno']))
            ->when(! empty($f['curso']), fn ($q) => $q->where('curso', $f['curso']))
            ->when(! empty($f['periodo']), fn ($q) => $q->where('periodo', $f['periodo']))
            ->when(! empty($f['estado']), fn ($q) => $q->where('estado', $f['estado']));
    }

    /** Notas de los cursos asignados al profesor. */
    public function scopeDeProfesor(Builder $q, User $profesor): Builder
    {
        return $q->whereIn('curso', DB::table('curso_profesor')->where('user_id', $profesor->id)->select('curso'));
    }
}
