<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\CoutConsomme;
use App\Statistiques\Domain\CoutsConsommes;

final class CoutsEnMemoire implements CoutsConsommes
{
    /** @var array<string, CoutConsomme> */
    private array $couts = [];

    public function avec(string $projetId, CoutConsomme $cout): self
    {
        $this->couts[$projetId] = $cout;

        return $this;
    }

    public function coutConsomme(string $projetId, \DateTimeImmutable $jour): CoutConsomme
    {
        return $this->couts[$projetId] ?? new CoutConsomme(null, 0);
    }
}
