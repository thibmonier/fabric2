<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Infrastructure;

use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use App\Acces\Infrastructure\NomsAffichageUtilisateurs;
use App\Tests\Support\InMemoryUtilisateurRepository;
use PHPUnit\Framework\TestCase;

// US-031, US-032 : le nom d'affichage d'un code de compte vient du profil, le code reste le repli.
final class NomsAffichageUtilisateursTest extends TestCase
{
    public function testDonneLeNomDuProfilConnu(): void
    {
        $noms = new NomsAffichageUtilisateurs(new InMemoryUtilisateurRepository(new Utilisateur('camille-cp', 'Camille Roux', Role::ChefDeProjet)));

        self::assertSame('Camille Roux', $noms->nom('camille-cp'));
    }

    public function testGardeLeCodeQuandAucunProfilNEstConnu(): void
    {
        $noms = new NomsAffichageUtilisateurs(new InMemoryUtilisateurRepository());

        self::assertSame('marc-inconnu', $noms->nom('marc-inconnu'));
    }
}
