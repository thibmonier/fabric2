<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Application;

use App\Acces\Domain\Utilisateur;

/** Port : la personne connectée à la requête en cours, quelle que soit la technique d'authentification. */
interface UtilisateurCourant
{
    public function obtenir(): ?Utilisateur;
}
