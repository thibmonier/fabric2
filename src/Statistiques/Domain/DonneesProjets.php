<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Domain;

/** Ce que lit le dashboard Projets : les projets actifs du filtre et le nombre de personnes derrière leur coût consommé (base du masquage, US-008). */
final readonly class DonneesProjets
{
    /** @param list<ProjetDashboard> $projets */
    public function __construct(public array $projets, public int $personnes) {}
}
