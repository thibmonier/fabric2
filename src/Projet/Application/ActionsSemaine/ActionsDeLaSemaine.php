<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Application\ActionsSemaine;

use App\Projet\Domain\ProjetConsomme;

/** « À faire cette semaine » : les projets dont le point hebdomadaire manque et les actions échues des notes. */
final readonly class ActionsDeLaSemaine
{
    /**
     * @param list<ProjetConsomme> $pointsARemplir
     * @param list<ActionEchue>    $actionsEchues  la plus ancienne en premier
     */
    public function __construct(public array $pointsARemplir, public array $actionsEchues) {}

    public function estVide(): bool
    {
        return [] === $this->pointsARemplir && [] === $this->actionsEchues;
    }
}
