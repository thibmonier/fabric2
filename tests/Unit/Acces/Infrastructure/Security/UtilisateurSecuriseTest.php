<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Infrastructure\Security;

use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use App\Acces\Infrastructure\Security\UtilisateurSecurise;
use App\Acces\Infrastructure\Security\UtilisateurSecuriseProvider;
use App\Tests\Support\InMemoryUtilisateurRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class UtilisateurSecuriseTest extends TestCase
{
    #[DataProvider('rolesAttendus')]
    public function testLesRolesSymfonyDecoulentDuRoleMetier(Role $role, string $attendu): void
    {
        $utilisateur = new UtilisateurSecurise(new Utilisateur('x', 'X', $role));

        self::assertSame(['ROLE_USER', $attendu], $utilisateur->getRoles());
        self::assertSame('x', $utilisateur->getUserIdentifier());
    }

    /** @return iterable<string, array{Role, string}> */
    public static function rolesAttendus(): iterable
    {
        yield 'CP' => [Role::ChefDeProjet, 'ROLE_CP'];
        yield 'DP' => [Role::Directeur, 'ROLE_DP'];
        yield 'administrateur' => [Role::Administrateur, 'ROLE_ADMIN'];
    }

    public function testLeFournisseurChargeEtRafraichitUnUtilisateur(): void
    {
        $camille = new Utilisateur('camille-cp', 'Camille', Role::ChefDeProjet);
        $fournisseur = new UtilisateurSecuriseProvider(new InMemoryUtilisateurRepository($camille));

        $charge = $fournisseur->loadUserByIdentifier('camille-cp');
        $rafraichi = $fournisseur->refreshUser($charge);

        self::assertSame($camille, $rafraichi->utilisateur);
        self::assertTrue($fournisseur->supportsClass(UtilisateurSecurise::class));
        self::assertFalse($fournisseur->supportsClass(InMemoryUser::class));
    }

    public function testUnProfilSupprimePerdSaSession(): void
    {
        $fournisseur = new UtilisateurSecuriseProvider(new InMemoryUtilisateurRepository());

        $this->expectException(UserNotFoundException::class);

        $fournisseur->refreshUser(new UtilisateurSecurise(new Utilisateur('fantome', 'Fantôme', Role::Directeur)));
    }

    public function testLeFournisseurRefuseUnAutreTypeDUtilisateur(): void
    {
        $fournisseur = new UtilisateurSecuriseProvider(new InMemoryUtilisateurRepository());

        $this->expectException(UnsupportedUserException::class);

        $fournisseur->refreshUser(new InMemoryUser('x', null));
    }
}
