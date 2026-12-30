<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Application;

use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use App\Acces\Domain\UtilisateurRepository;

final readonly class ListerProfilsProposesHandler
{
    public function __construct(private UtilisateurRepository $utilisateurs) {}

    /** @return list<Utilisateur> */
    public function __invoke(): array
    {
        $profils = $this->utilisateurs->tous();
        // Ordre de la maquette : chef de projet, directeur, administrateur (l'ordre des cas de Role), puis par nom.
        $rang = static fn(Utilisateur $u): int => (int) array_search($u->role, Role::cases(), true);
        usort($profils, static fn(Utilisateur $a, Utilisateur $b): int => [$rang($a), $a->nom] <=> [$rang($b), $b->nom]);

        return $profils;
    }
}
