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

    public function testDeduitUnNomLisibleDuCodeQuandAucunProfilNEstConnu(): void
    {
        $noms = new NomsAffichageUtilisateurs(new InMemoryUtilisateurRepository());

        self::assertSame('Marc Inconnu', $noms->nom('marc-inconnu'));
        self::assertSame('Sasha', $noms->nom('sasha-cp'));
        self::assertSame('Anne Claire', $noms->nom('anne-claire-dp'));
    }

    public function testLeCodeSansSuffixeDeRoleResteEntier(): void
    {
        $noms = new NomsAffichageUtilisateurs(new InMemoryUtilisateurRepository());

        self::assertSame('Cp', $noms->nom('cp'));
    }
}
