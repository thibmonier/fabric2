<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\SommesFaits;
use App\Statistiques\Domain\SourceFaits;

final class SourceFaitsEnMemoire implements SourceFaits
{
    /** @var array<string, SommesFaits> */
    private array $projets = [];

    public function avec(string $projetId, SommesFaits $sommes): self
    {
        $this->projets[$projetId] = $sommes;

        return $this;
    }

    public function sommes(string $projetId, \DateTimeImmutable $jour): ?SommesFaits
    {
        return $this->projets[$projetId] ?? null;
    }
}
