<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Application\Arbitrage;

use App\Projet\Domain\Arbitrage;
use App\Projet\Domain\ArbitrageRepository;
use App\Shared\Domain\Horloge;

final readonly class ArbitragesDuProjetHandler
{
    public function __construct(private ArbitrageRepository $arbitrages, private Horloge $horloge) {}

    /** @return list<ArbitrageVue> */
    public function __invoke(string $projetId): array
    {
        $maintenant = $this->horloge->maintenant();

        return array_map(static fn(Arbitrage $a): ArbitrageVue => new ArbitrageVue($a, $a->enRetard($maintenant)), $this->arbitrages->duProjet($projetId));
    }
}
