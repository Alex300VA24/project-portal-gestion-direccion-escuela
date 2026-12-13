<?php

namespace App\Shared\Events;

final readonly class MatriculasOficialesModificadas
{
    /** @param list<int> $estudiantesIds */
    public function __construct(
        public int $escuela,
        public int $periodo,
        public array $estudiantesIds,
        public string $origen,
        public string $referencia,
    ) {}
}
