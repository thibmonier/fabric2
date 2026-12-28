<?php

declare(strict_types=1);

// Story: US-002

namespace App\Staffing\Domain;

/**
 * Temps consommé par un collaborateur sur un projet (et un lot) un jour donné.
 * `projetId` et `lotId` désignent le module Projet : références par identifiant (Deptrac interdit Domain → Domain).
 */
final readonly class Temps
{
    public function __construct(
        public string $id,
        public Collaborateur $collaborateur,
        public string $projetId,
        public ?string $lotId,
        public \DateTimeImmutable $jour,
        public string $jours,
        public bool $facturable,
        public string $sourceId,
        public string $cleSource,
    ) {}
}
