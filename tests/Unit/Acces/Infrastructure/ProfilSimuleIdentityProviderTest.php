<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Infrastructure;

use App\Acces\Domain\ProfilInconnu;
use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use App\Acces\Infrastructure\ProfilSimuleIdentityProvider;
use App\Tests\Support\InMemoryUtilisateurRepository;
use PHPUnit\Framework\TestCase;

final class ProfilSimuleIdentityProviderTest extends TestCase
{
    public function testAuthentifieUnProfilConnu(): void
    {
        $camille = new Utilisateur('camille-cp', 'Camille', Role::ChefDeProjet);
        $fournisseur = new ProfilSimuleIdentityProvider(new InMemoryUtilisateurRepository($camille));

        self::assertSame($camille, $fournisseur->authentifier('camille-cp'));
    }

    public function testRefuseUnProfilInconnu(): void
    {
        $fournisseur = new ProfilSimuleIdentityProvider(new InMemoryUtilisateurRepository());

        $this->expectException(ProfilInconnu::class);
        $this->expectExceptionMessage('inconnu');

        $fournisseur->authentifier('inconnu');
    }
}
