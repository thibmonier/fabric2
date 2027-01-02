<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Infrastructure\Security;

use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use App\Acces\Infrastructure\Security\BuVoter;
use App\Acces\Infrastructure\Security\UtilisateurSecurise;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

// US-020 : les chiffres de la BU sont ceux du directeur et de l'administrateur ; le chef de projet est refusé (CA-4).
final class BuVoterTest extends TestCase
{
    public function testLeDirecteurEtLAdministrateurVoientLesChiffresDeLaBu(): void
    {
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter(Role::Directeur, 'BU_VOIR_CHIFFRES'));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter(Role::Administrateur, 'BU_VOIR_CHIFFRES'));
    }

    public function testLeDirecteurEtLAdministrateurVoientLeStaffingEtLeChefDeProjetEstRefuse(): void
    {
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter(Role::Directeur, 'BU_VOIR_STAFFING'));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter(Role::Administrateur, 'BU_VOIR_STAFFING'));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->voter(Role::ChefDeProjet, 'BU_VOIR_STAFFING'));
        self::assertSame(VoterInterface::ACCESS_DENIED, (new BuVoter())->vote(new NullToken(), null, ['BU_VOIR_STAFFING']));
    }

    public function testLeChefDeProjetEstRefuse(): void
    {
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->voter(Role::ChefDeProjet, 'BU_VOIR_CHIFFRES'));
    }

    public function testLeDirecteurEtLAdministrateurVoientLEcranFinanceEtLeChefDeProjetEstRefuse(): void
    {
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter(Role::Directeur, 'BU_VOIR_FINANCE'));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter(Role::Administrateur, 'BU_VOIR_FINANCE'));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->voter(Role::ChefDeProjet, 'BU_VOIR_FINANCE'));
        self::assertSame(VoterInterface::ACCESS_DENIED, (new BuVoter())->vote(new NullToken(), null, ['BU_VOIR_FINANCE']));
    }

    // US-057 : le dashboard Projets est celui du directeur et de l'administrateur ; le chef de projet est refusé (CA-6).
    public function testLeDirecteurEtLAdministrateurVoientLeDashboardProjetsEtLeChefDeProjetEstRefuse(): void
    {
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter(Role::Directeur, 'BU_VOIR_PROJETS'));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter(Role::Administrateur, 'BU_VOIR_PROJETS'));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->voter(Role::ChefDeProjet, 'BU_VOIR_PROJETS'));
        self::assertSame(VoterInterface::ACCESS_DENIED, (new BuVoter())->vote(new NullToken(), null, ['BU_VOIR_PROJETS']));
    }

    public function testSansSessionLAccesEstRefuse(): void
    {
        self::assertSame(VoterInterface::ACCESS_DENIED, (new BuVoter())->vote(new NullToken(), null, ['BU_VOIR_CHIFFRES']));
    }

    public function testUnAutreDroitNEstPasDeSaCompetence(): void
    {
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $this->voter(Role::Directeur, 'ACTIVITE_VOIR'));
    }

    private function voter(Role $role, string $attribut): int
    {
        $utilisateur = new UtilisateurSecurise(new Utilisateur('u', 'U', $role));
        $jeton = new UsernamePasswordToken($utilisateur, 'main', $utilisateur->getRoles());

        return (new BuVoter())->vote($jeton, null, [$attribut]);
    }
}
