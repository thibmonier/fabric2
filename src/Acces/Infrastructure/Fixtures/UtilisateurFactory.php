<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Infrastructure\Fixtures;

use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/** @extends PersistentObjectFactory<Utilisateur> */
final class UtilisateurFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Utilisateur::class;
    }

    protected function defaults(): array
    {
        return [
            'code' => self::faker()->unique()->slug(2),
            'nom' => self::faker()->firstName(),
            'role' => Role::ChefDeProjet,
        ];
    }
}
