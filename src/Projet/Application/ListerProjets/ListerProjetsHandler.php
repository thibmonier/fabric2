<?php

declare(strict_types=1);

// Story: US-003

namespace App\Projet\Application\ListerProjets;

use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetLecture;
use App\Shared\Application\PerimetreCourant;

/** Projets du périmètre de la personne connectée, avec leur consommé. Même handler pour l'écran et l'API. */
final readonly class ListerProjetsHandler
{
    public function __construct(private ProjetLecture $projets, private PerimetreCourant $perimetre) {}

    /** @return list<ProjetConsomme> */
    public function __invoke(ListerProjets $requete = new ListerProjets()): array
    {
        return $this->projets->lister($this->perimetre->obtenir(), $requete->tri, $requete->descendant);
    }
}
