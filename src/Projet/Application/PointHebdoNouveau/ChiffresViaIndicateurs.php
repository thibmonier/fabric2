<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Application\PointHebdoNouveau;

use App\Projet\Domain\ChiffresImportes;
use App\Projet\Domain\ChiffresProjet;
use App\Statistiques\Application\IndicateursProjetHandler;

/** Les chiffres du point sont ceux de la fiche projet : aucun calcul d'indicateur ici, seulement leur lecture. */
final readonly class ChiffresViaIndicateurs implements ChiffresProjet
{
    public function __construct(private IndicateursProjetHandler $indicateurs) {}

    public function duProjet(string $projetId): ChiffresImportes
    {
        $indicateurs = ($this->indicateurs)($projetId);

        return new ChiffresImportes(
            $indicateurs->consommeJours,
            $indicateurs->resteAFaireJours,
            $indicateurs->atterrissage->valeur,
            $indicateurs->derive->termes['budget_revise'] ?? null,
        );
    }
}
