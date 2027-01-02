<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Application\Risques;

use App\Projet\Domain\Risque;
use App\Projet\Domain\RisqueRepository;
use App\Projet\Domain\RisqueSuivi;
use App\Shared\Domain\Horloge;

/** Le droit PROJET_VOIR est exigé par l'appelant : le directeur lit, il ne gère pas. */
final readonly class ListerRisquesHandler
{
    public function __construct(private RisqueRepository $risques, private Horloge $horloge) {}

    public function __invoke(string $projetId): RisquesDuProjet
    {
        $jour = $this->horloge->maintenant();
        $suivis = array_map(static fn(Risque $r): RisqueSuivi => RisqueSuivi::de($r, $jour), $this->risques->ouvertsDuProjet($projetId));

        return new RisquesDuProjet($suivis, \count($suivis) >= Risque::PLAFOND_OUVERTS);
    }
}
