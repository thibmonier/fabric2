<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Application\ConsulterDashboardProjets;

use App\Statistiques\Domain\FiltresProjets;

/** Requête de l'écran et de l'API du dashboard Projets : les filtres, et le tri du tableau (sans effet sur les tuiles ni les graphiques). */
final readonly class ConsulterDashboardProjets
{
    public function __construct(public FiltresProjets $filtres, public ColonneProjets $tri = ColonneProjets::Derive, public bool $descendant = true) {}
}
