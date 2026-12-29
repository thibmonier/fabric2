<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Presentation;

use App\Projet\Application\Echeancier\ConsulterEcheancierHandler;
use App\Projet\Application\Echeancier\Echeancier;
use App\Projet\Domain\ProjetConsomme;
use App\Statistiques\Application\IndicateursProjetHandler;

/**
 * L'échéancier tel que l'écran et l'API le montrent : les montants sont retirés ici, avant tout gabarit ou sérialisation,
 * quand la marge à terminaison du projet est masquée (US-008) : aucun euro ne doit alors sortir de la fiche.
 */
final readonly class EcheancierProjet
{
    public function __construct(private ConsulterEcheancierHandler $consulter, private IndicateursProjetHandler $indicateurs) {}

    /** Le droit PROJET_VOIR est exigé par l'appelant sur le projet. */
    public function __invoke(ProjetConsomme $projet): Echeancier
    {
        $echeancier = ($this->consulter)($projet->id);
        if ([] === $echeancier->lignes) {
            return $echeancier;
        }
        $raison = ($this->indicateurs)($projet->id)->margeATerminaison->raisonMasquage;

        return null === $raison ? $echeancier : $echeancier->masquer($raison);
    }
}
