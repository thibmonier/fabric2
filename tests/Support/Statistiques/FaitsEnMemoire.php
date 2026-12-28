<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\FaitQuotidienProjet;
use App\Statistiques\Domain\FaitsProjetRepository;

final class FaitsEnMemoire implements FaitsProjetRepository
{
    /** @var array<string, FaitQuotidienProjet> */
    public array $faits = [];

    public function trouver(string $projetId, \DateTimeImmutable $jour): ?FaitQuotidienProjet
    {
        return $this->faits[$projetId . '|' . $jour->format('Y-m-d')] ?? null;
    }

    public function enregistrer(FaitQuotidienProjet $fait): void
    {
        $this->faits[$fait->projetId() . '|' . $fait->jour()->format('Y-m-d')] = $fait;
    }
}
