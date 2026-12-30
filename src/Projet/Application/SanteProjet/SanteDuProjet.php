<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Application\SanteProjet;

use App\Projet\Domain\StatutCalcule;

/** Santé calculée d'un projet pour la fiche et l'API ; `sansAnalyse` : rouge sans point hebdomadaire cette semaine (« Aucune analyse du chef de projet »). */
final readonly class SanteDuProjet
{
    public function __construct(public StatutCalcule $statut, public bool $sansAnalyse) {}
}
