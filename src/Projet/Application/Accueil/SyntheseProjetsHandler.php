<?php

declare(strict_types=1);

// Story: US-035

namespace App\Projet\Application\Accueil;

use App\Projet\Application\ListerProjets\ListerProjetsHandler;
use App\Statistiques\Application\AgregatsProjets;

/** Les accueils CP et DP partagent la liste des projets : mêmes indicateurs (donc même masquage), agrégés. */
final readonly class SyntheseProjetsHandler
{
    public function __construct(private ListerProjetsHandler $lister) {}

    public function __invoke(): SyntheseProjets
    {
        $projets = ($this->lister)();

        return new SyntheseProjets($projets, AgregatsProjets::depuis(array_map(static fn($ligne) => $ligne->indicateurs, $projets)));
    }
}
