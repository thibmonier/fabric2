<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Infrastructure;

use App\Acces\Domain\IdentityProvider;
use App\Acces\Domain\ProfilInconnu;
use App\Acces\Domain\Utilisateur;
use App\Acces\Domain\UtilisateurRepository;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

// Prototype : le code du profil suffit, sans mot de passe. Ne doit jamais être actif en production (voir CA-4).
#[AsAlias(IdentityProvider::class)]
final readonly class ProfilSimuleIdentityProvider implements IdentityProvider
{
    public function __construct(private UtilisateurRepository $utilisateurs) {}

    public function authentifier(string $code): Utilisateur
    {
        return $this->utilisateurs->parCode($code) ?? throw ProfilInconnu::pourCode($code);
    }
}
