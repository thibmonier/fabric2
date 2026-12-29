<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Infrastructure\Security;

use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use App\Acces\Infrastructure\Security\ActiviteVoter;
use App\Acces\Infrastructure\Security\UtilisateurSecurise;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

// US-019 : l'activité de l'entité (staffing de toutes les personnes) est celle du directeur seul.
final class ActiviteVoterTest extends TestCase
{
    public function testLeDirecteurVoitLActiviteDeLEntite(): void
    {
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter(Role::Directeur, 'ACTIVITE_VOIR'));
    }

    public function testLeChefDeProjetEtLAdministrateurSontRefuses(): void
    {
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->voter(Role::ChefDeProjet, 'ACTIVITE_VOIR'));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->voter(Role::Administrateur, 'ACTIVITE_VOIR'));
    }

    public function testSansSessionLAccesEstRefuse(): void
    {
        self::assertSame(VoterInterface::ACCESS_DENIED, (new ActiviteVoter())->vote(new NullToken(), null, ['ACTIVITE_VOIR']));
    }

    public function testUnAutreDroitNEstPasDeSaCompetence(): void
    {
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $this->voter(Role::Directeur, 'IMPORTER'));
    }

    private function voter(Role $role, string $attribut): int
    {
        $utilisateur = new UtilisateurSecurise(new Utilisateur('u', 'U', $role));
        $jeton = new UsernamePasswordToken($utilisateur, 'main', $utilisateur->getRoles());

        return (new ActiviteVoter())->vote($jeton, null, [$attribut]);
    }
}
