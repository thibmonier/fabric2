<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Infrastructure\Fixtures;

use App\Acces\Domain\Role;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

// Les trois profils de démonstration (données fictives) proposés sur la page de connexion.
final class ProfilsSimulesFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Administrateur démo', 'role' => Role::Administrateur]);
    }
}
