<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Application\Risques;

use App\Projet\Domain\RisqueSuivi;

/** Risques ouverts d'un projet, échéance la plus proche d'abord ; `plafondAtteint` : le formulaire de déclaration n'a plus de place. Mêmes données pour l'écran et l'API. */
final readonly class RisquesDuProjet
{
    /** @param list<RisqueSuivi> $risques */
    public function __construct(public array $risques, public bool $plafondAtteint) {}
}
