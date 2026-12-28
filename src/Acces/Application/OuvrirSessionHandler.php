<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Application;

use App\Acces\Domain\IdentityProvider;
use App\Acces\Domain\ProfilInconnu;
use App\Acces\Domain\Utilisateur;

// Même handler pour l'écran et l'API : seule la présentation de la réponse diffère.
final readonly class OuvrirSessionHandler
{
    public function __construct(private IdentityProvider $identityProvider) {}

    /** @throws ProfilInconnu */
    public function __invoke(OuvrirSession $commande): Utilisateur
    {
        return $this->identityProvider->authentifier($commande->profil);
    }
}
