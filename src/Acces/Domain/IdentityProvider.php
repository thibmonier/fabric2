<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Domain;

/**
 * Port d'identification. Le prototype branche des profils simulés ; le lot 1 branchera OIDC avec double
 * authentification (SEC-01) sans toucher aux voters ni aux handlers.
 */
interface IdentityProvider
{
    /** @throws ProfilInconnu */
    public function authentifier(string $code): Utilisateur;
}
