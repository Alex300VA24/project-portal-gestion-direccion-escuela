<?php

namespace App\Modules\TesisProyectoTesis\Models;

use App\Modules\TesisProyectoTesis\Models\Concerns\UsaUuid;
use App\Shared\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Criterio de una versión de la rúbrica. «Quitar» lo deja Inactivo: nunca se borra un criterio usado en una revisión.
 */
final class CriterioRubrica extends ModuleModel
{
    use UsaUuid;

    public const ACTIVO = 'Activo';

    public const INACTIVO = 'Inactivo';

    public const APLICA = ['Ambas', 'Proyecto', 'Tesis'];

    protected $table = 'tesis.criterio_rubrica';

    protected $primaryKey = 'id_criterio';

    public $timestamps = false;

    protected $fillable = [
        'id_rubrica',
        'descripcion',
        'puntaje_maximo',
        'orden',
        'seccion',
        'aplica_a',
        'estado',
        'permite_no_aplica',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'permite_no_aplica' => 'boolean',
        ];
    }

    public function rubrica(): BelongsTo
    {
        return $this->belongsTo(Rubrica::class, 'id_rubrica', 'id_rubrica');
    }

    public function activo(): bool
    {
        return $this->estado === self::ACTIVO;
    }

    public function aplicaA(string $etapa): bool
    {
        return $this->aplica_a === 'Ambas' || $this->aplica_a === $etapa;
    }
}
