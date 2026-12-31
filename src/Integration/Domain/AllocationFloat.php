<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Domain;

/** Une allocation Float : une personne sur un projet, du `debut` à la `fin` (AAAA-MM-JJ), `heuresParJour` chaque jour ouvré. */
final readonly class AllocationFloat
{
    public function __construct(
        public string $id,
        public string $personneId,
        public string $projetId,
        public string $debut,
        public string $fin,
        public float $heuresParJour,
        public bool $ferme,
    ) {}
}
