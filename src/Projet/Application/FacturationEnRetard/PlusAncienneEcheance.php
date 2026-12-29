<?php

declare(strict_types=1);

// Story: US-039

namespace App\Projet\Application\FacturationEnRetard;

use App\Projet\Domain\NiveauAlerte;

/** L'échéance en retard depuis le plus longtemps : de quoi la nommer et ouvrir l'échéancier de son projet. */
final readonly class PlusAncienneEcheance
{
    public function __construct(
        public string $projetId,
        public string $projetNom,
        public string $libelle,
        public int $retardJours,
        public NiveauAlerte $niveau,
    ) {}
}
