<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\TendancesLecture;

final class TendancesEnMemoire implements TendancesLecture
{
    /** @var array<string, array<string, Quantite>> */
    public array $atterrissages = [];

    /** @var list<\DateTimeImmutable> les jours demandés au dernier appel */
    public array $jourDemandes = [];

    public function avec(string $projetId, string $jour, string $jours): self
    {
        $this->atterrissages[$projetId][$jour] = Quantite::depuis($jours);

        return $this;
    }

    public function atterrissages(array $projetIds, array $jours): array
    {
        $this->jourDemandes = $jours;

        return array_intersect_key($this->atterrissages, array_flip($projetIds));
    }
}
