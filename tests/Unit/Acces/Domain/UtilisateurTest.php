<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Domain;

use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UtilisateurTest extends TestCase
{
    public function testUnUtilisateurPorteSonCodeSonNomEtSonRole(): void
    {
        $utilisateur = new Utilisateur('camille-cp', 'Camille', Role::ChefDeProjet);

        self::assertSame('camille-cp', $utilisateur->code);
        self::assertSame('Camille', $utilisateur->nom);
        self::assertSame(Role::ChefDeProjet, $utilisateur->role);
    }

    #[DataProvider('identitesInvalides')]
    public function testUneIdentiteVideEstRefusee(string $code, string $nom): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Utilisateur($code, $nom, Role::Directeur);
    }

    /** @return iterable<string, array{string, string}> */
    public static function identitesInvalides(): iterable
    {
        yield 'code vide' => ['', 'Dominique'];
        yield 'code blanc' => ['   ', 'Dominique'];
        yield 'nom vide' => ['dominique-dp', ''];
        yield 'nom blanc' => ['dominique-dp', '  '];
    }

    #[DataProvider('libelles')]
    public function testChaqueRoleAUnLibelleFrancais(Role $role, string $libelle): void
    {
        self::assertSame($libelle, $role->libelle());
    }

    /** @return iterable<string, array{Role, string}> */
    public static function libelles(): iterable
    {
        yield 'CP' => [Role::ChefDeProjet, 'Chef de projet'];
        yield 'DP' => [Role::Directeur, 'Directeur de projets'];
        yield 'administrateur' => [Role::Administrateur, 'Administrateur'];
    }

    #[DataProvider('valeursStockees')]
    public function testLesValeursStockeesDesRolesSontStables(Role $role, string $valeur): void
    {
        self::assertSame($valeur, $role->value);
    }

    /** @return iterable<string, array{Role, string}> */
    public static function valeursStockees(): iterable
    {
        yield 'CP' => [Role::ChefDeProjet, 'CP'];
        yield 'DP' => [Role::Directeur, 'DP'];
        yield 'administrateur' => [Role::Administrateur, 'ADMIN'];
    }

    public function testLePerimetreDesProjetsDependDuRole(): void
    {
        $cp = (new Utilisateur('camille-cp', 'Camille', Role::ChefDeProjet))->perimetreProjets();
        $dp = (new Utilisateur('dominique-dp', 'Dominique', Role::Directeur))->perimetreProjets();
        $admin = (new Utilisateur('admin', 'Admin', Role::Administrateur))->perimetreProjets();

        self::assertSame('camille-cp', $cp->chefProjetCode());
        self::assertFalse($cp->autorise('alex-cp'));
        self::assertTrue($dp->autorise('alex-cp'));
        self::assertTrue($admin->autorise('alex-cp'));
        self::assertFalse($admin->estVide());
    }
}
