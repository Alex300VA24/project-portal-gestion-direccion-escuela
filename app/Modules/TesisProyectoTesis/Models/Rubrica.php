<?php

namespace App\Modules\TesisProyectoTesis\Models;

use App\Modules\TesisProyectoTesis\Models\Concerns\UsaUuid;
use App\Modules\TesisProyectoTesis\Policies\RubricaPolicy;
use App\Shared\Models\ModuleModel;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Versión de la rúbrica única. Ciclo: Borrador (solo lo ve el Director) → Vigente (una sola) → Historica.
 */
#[UsePolicy(RubricaPolicy::class)]
final class Rubrica extends ModuleModel
{
    use UsaUuid;

    public const BORRADOR = 'Borrador';

    public const VIGENTE = 'Vigente';

    public const HISTORICA = 'Historica';

    protected $table = 'tesis.rubrica';

    protected $primaryKey = 'id_rubrica';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'etapa',
        'version',
        'estado',
        'creada_en',
        'creada_por',
        'publicada_en',
        'publicada_por',
        'nota_publicacion',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'creada_en' => 'datetime',
            'publicada_en' => 'datetime',
        ];
    }

    /** Todos los criterios de la versión (activos e inactivos), por orden. */
    public function criterios(): HasMany
    {
        return $this->hasMany(CriterioRubrica::class, 'id_rubrica', 'id_rubrica')->orderBy('orden');
    }

    public function criteriosActivos(): HasMany
    {
        return $this->criterios()->where('estado', CriterioRubrica::ACTIVO);
    }

    public function esBorrador(): bool
    {
        return $this->estado === self::BORRADOR;
    }
}
