<?php

declare(strict_types=1);

// Story: US-001, US-003

namespace App\Acces\Domain;

use App\Shared\Domain\PerimetreProjets;

/**
 * Personne qui se connecte. Au prototype, une ligne par profil simulé ; le lot 1 la rattachera à l'annuaire OIDC.
 */
final readonly class Utilisateur
{
    public function __construct(
        public string $code,
        public string $nom,
        public Role $role,
    ) {
        if ('' === trim($code) || '' === trim($nom)) {
            throw new \InvalidArgumentException('Un utilisateur a un code et un nom non vides.');
        }
    }

    /** CP : ses projets ; DP et administrateur : tous. Le périmètre dit ce qu'on lit : l'écriture reste réservée par rôle (ProjetVoter). */
    public function perimetreProjets(): PerimetreProjets
    {
        return match ($this->role) {
            Role::ChefDeProjet => PerimetreProjets::deChefDeProjet($this->code),
            Role::Directeur => PerimetreProjets::tous(),
            Role::Administrateur => PerimetreProjets::tous(),
        };
    }
}
