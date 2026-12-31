<?php

declare(strict_types=1);

// Story: US-042

namespace App\Projet\Application\PointHebdoAOuvrir;

use App\Projet\Domain\ColonneTri;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoRepository;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetLecture;
use App\Shared\Application\PerimetreCourant;
use App\Shared\Application\PointHebdoAOuvrir;
use App\Shared\Domain\Horloge;

/**
 * Le projet que l'entrée « Point hebdomadaire » du menu ouvre : le premier (par nom) dont le point de la semaine manque, sinon le premier,
 * dont l'écran montre l'historique avec la semaine en cours en tête. Deux requêtes (périmètre, puis points de la semaine), jamais une par projet.
 */
final readonly class PointHebdoAOuvrirHandler implements PointHebdoAOuvrir
{
    public function __construct(private ProjetLecture $projets, private PerimetreCourant $perimetre, private PointHebdoRepository $points, private Horloge $horloge) {}

    public function projetId(): ?string
    {
        $ids = array_map(
            static fn(ProjetConsomme $projet): string => $projet->id,
            $this->projets->lister($this->perimetre->obtenir(), ColonneTri::Nom, false),
        );
        if ([] === $ids) {
            return null;
        }
        $faits = array_flip($this->points->projetsAvecPoint($ids, PointHebdo::lundiDe($this->horloge->maintenant())));

        foreach ($ids as $id) {
            if (!isset($faits[$id])) {
                return $id;
            }
        }

        return $ids[0];
    }
}
