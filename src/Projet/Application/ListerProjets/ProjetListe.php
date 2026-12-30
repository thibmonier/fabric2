<?php

declare(strict_types=1);

// Story: US-031, US-016

namespace App\Projet\Application\ListerProjets;

use App\Projet\Domain\Jalon;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\StatutCalcule;
use App\Statistiques\Application\IndicateursProjet;

/** Une ligne de la liste : le projet et ses indicateurs, ceux de la fiche (masquage des marges déjà appliqué). */
final readonly class ProjetListe
{
    /**
     * @param ?StatutCalcule $sante      santé calculée par le moteur d'alertes ; nulle tant que le projet n'a jamais été évalué (jamais verte par défaut)
     * @param bool           $sansAnalyse projet rouge dont le chef de projet n'a enregistré aucun point cette semaine
     * @param list<?string>  $tendance    atterrissage en jours (2 décimales) à la fin des 8 dernières semaines, du plus ancien au plus récent ; nul là où l'historique manque
     * @param ?Jalon         $prochainJalon prochain jalon à partir du lundi de la semaine courante
     */
    public function __construct(public ProjetConsomme $projet, public IndicateursProjet $indicateurs, public ?StatutCalcule $sante = null, public bool $sansAnalyse = false, public array $tendance = [], public ?Jalon $prochainJalon = null) {}

    /** Dérive en % du budget (positive : le projet dépasse), nulle si non calculable : ces projets passent après les autres. */
    public function derive(): ?float
    {
        return null === $this->indicateurs->derivePourcentage ? null : (float) $this->indicateurs->derivePourcentage;
    }
}
