<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\SommesFaits;
use App\Statistiques\Domain\SourceFaits;

final class SourceFaitsEnMemoire implements SourceFaits
{
    /** @var array<string, SommesFaits> */
    private array $projets = [];

    /** @var array<string, SommesFaits> */
    private array $jours = [];

    /** @var array<string, \DateTimeImmutable> */
    private array $premiersJours = [];

    public function avec(string $projetId, SommesFaits $sommes): self
    {
        $this->projets[$projetId] = $sommes;

        return $this;
    }

    /** Les sommes du projet un jour précis (historique) ; `avec` reste la valeur de tous les autres jours. */
    public function avecJour(string $projetId, string $jour, SommesFaits $sommes): self
    {
        $this->jours[$projetId . '@' . $jour] = $sommes;

        return $this;
    }

    public function avecPremierJour(string $projetId, string $jour): self
    {
        $this->premiersJours[$projetId] = new \DateTimeImmutable($jour);

        return $this;
    }

    public function sommes(string $projetId, \DateTimeImmutable $jour): ?SommesFaits
    {
        return $this->jours[$projetId . '@' . $jour->format('Y-m-d')] ?? $this->projets[$projetId] ?? null;
    }

    public function premierJourDeTemps(string $projetId): ?\DateTimeImmutable
    {
        return $this->premiersJours[$projetId] ?? null;
    }
}
