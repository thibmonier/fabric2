<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Application\ResteAFaire;

use App\Projet\Domain\LotResume;
use App\Projet\Domain\LotsDuProjet;

final readonly class LotsDuProjetHandler
{
    public function __construct(private LotsDuProjet $lots) {}

    /** @return list<LotResume> */
    public function __invoke(string $projetId): array
    {
        return $this->lots->lots($projetId);
    }
}
