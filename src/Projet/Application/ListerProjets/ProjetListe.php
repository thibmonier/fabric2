<?php

declare(strict_types=1);

// Story: US-031, US-016

namespace App\Projet\Application\ListerProjets;

use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\StatutCalcule;
use App\Statistiques\Application\IndicateursProjet;

/** Une ligne de la liste : le projet et ses indicateurs, ceux de la fiche (masquage des marges déjà appliqué). */
final readonly class ProjetListe
{
    /**
     * @param ?StatutCalcule $sante      santé calculée par le moteur d'alertes ; nulle tant que le projet n'a jamais été évalué (jamais verte par défaut)
     * @param bool           $sansAnalyse projet rouge dont le chef de projet n'a enregistré aucun point cette semaine
     */
    public function __construct(public ProjetConsomme $projet, public IndicateursProjet $indicateurs, public ?StatutCalcule $sante = null, public bool $sansAnalyse = false) {}

    /** Dérive en % du budget (positive : le projet dépasse), nulle si non calculable : ces projets passent après les autres. */
    public function derive(): ?float
    {
        return null === $this->indicateurs->derivePourcentage ? null : (float) $this->indicateurs->derivePourcentage;
    }
}
