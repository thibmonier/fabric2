<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Infrastructure\Security;

use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use App\Acces\Infrastructure\Security\ImportVoter;
use App\Acces\Infrastructure\Security\UtilisateurSecurise;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class ImportVoterTest extends TestCase
{
    public function testSeulLAdministrateurPeutImporter(): void
    {
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter(Role::Administrateur, 'IMPORTER'));
    }

    public function testLeChefDeProjetEtLeDirecteurSontRefuses(): void
    {
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->voter(Role::ChefDeProjet, 'IMPORTER'));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->voter(Role::Directeur, 'IMPORTER'));
    }

    public function testSansSessionLAccesEstRefuse(): void
    {
        self::assertSame(VoterInterface::ACCESS_DENIED, (new ImportVoter())->vote(new NullToken(), null, ['IMPORTER']));
    }

    public function testUnAutreDroitNEstPasDeSaCompetence(): void
    {
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $this->voter(Role::Administrateur, 'PROJET_VOIR'));
    }

    private function voter(Role $role, string $attribut): int
    {
        $utilisateur = new UtilisateurSecurise(new Utilisateur('u', 'U', $role));
        $jeton = new UsernamePasswordToken($utilisateur, 'main', $utilisateur->getRoles());

        return (new ImportVoter())->vote($jeton, null, [$attribut]);
    }
}
