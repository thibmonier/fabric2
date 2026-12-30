<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Domain;

/** Port : la santé calculée d'un projet à cet instant (sans rien écrire), pour qu'une saisie ne masque jamais un rouge. */
interface StatutCalculeProjets
{
    public function duProjet(string $projetId): StatutCalcule;
}
