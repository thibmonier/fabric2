<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Domain;

interface FaitsProjetRepository
{
    public function trouver(string $projetId, \DateTimeImmutable $jour): ?FaitQuotidienProjet;

    public function enregistrer(FaitQuotidienProjet $fait): void;
}
