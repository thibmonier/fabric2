<?php

declare(strict_types=1);

// Story: US-031

namespace App\Projet\Application\ListerProjets;

use App\Projet\Domain\ProjetConsomme;
use App\Statistiques\Application\IndicateursProjet;

/** Une ligne de la liste : le projet et ses indicateurs, ceux de la fiche (masquage des marges déjà appliqué). */
final readonly class ProjetListe
{
    public function __construct(public ProjetConsomme $projet, public IndicateursProjet $indicateurs) {}

    /** Dérive en % du budget (positive : le projet dépasse), nulle si non calculable : ces projets passent après les autres. */
    public function derive(): ?float
    {
        return null === $this->indicateurs->derivePourcentage ? null : (float) $this->indicateurs->derivePourcentage;
    }
}
