<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Infrastructure\Security;

use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use Symfony\Component\Security\Core\User\UserInterface;

// Adaptateur : le Domain ne connaît pas UserInterface.
final readonly class UtilisateurSecurise implements UserInterface
{
    public function __construct(public Utilisateur $utilisateur) {}

    public function getUserIdentifier(): string
    {
        // L'invariant « code non vide » est garanti par Utilisateur ; PHPStan ne le déduit pas.
        return '' !== $this->utilisateur->code ? $this->utilisateur->code : throw new \LogicException('Code utilisateur vide.');
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        return ['ROLE_USER', match ($this->utilisateur->role) {
            Role::ChefDeProjet => 'ROLE_CP',
            Role::Directeur => 'ROLE_DP',
            Role::Administrateur => 'ROLE_ADMIN',
        }];
    }
}
