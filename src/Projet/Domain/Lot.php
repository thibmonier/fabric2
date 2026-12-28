<?php

declare(strict_types=1);

// Story: US-002

namespace App\Projet\Domain;

final readonly class Lot
{
    public function __construct(
        public string $id,
        public Projet $projet,
        public string $libelle,
        public ?string $budgetJours,
        public string $sourceId,
        public string $cleSource,
    ) {}
}
