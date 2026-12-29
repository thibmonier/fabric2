<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Domain;

/** Port : les chiffres importés d'un projet (mêmes valeurs que la fiche projet). Le droit sur le projet est vérifié par l'appelant. */
interface ChiffresProjet
{
    public function duProjet(string $projetId): ChiffresImportes;
}
