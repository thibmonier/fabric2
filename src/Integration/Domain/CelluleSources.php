<?php

declare(strict_types=1);

// Story: US-069

namespace App\Integration\Domain;

/** Une personne, un projet et une semaine (son lundi) où les deux sources ne disent pas la même chose : jours planifiés fermes (Float) et jours saisis (Everwin), en centièmes. */
final readonly class CelluleSources
{
    public function __construct(
        public string $collaborateurId,
        public string $personne,
        public string $projetId,
        public string $projet,
        public \DateTimeImmutable $semaine,
        public int $planifie,
        public int $saisi,
    ) {}
}
