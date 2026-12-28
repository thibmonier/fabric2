<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Domain;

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
}
