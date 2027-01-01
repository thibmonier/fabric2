<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Infrastructure\Security;

use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use App\Acces\Infrastructure\Security\ControleAlertesVoter;
use App\Acces\Infrastructure\Security\UtilisateurSecurise;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

// US-056 CA-5 : le directeur et l'administrateur lisent l'état du contrôle des alertes, jamais le chef de projet.
final class ControleAlertesVoterTest extends TestCase
{
    public function testLeDirecteurEtLAdministrateurLisentLEtatDuControle(): void
    {
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter(Role::Directeur, 'CONTROLE_ALERTES_VOIR'));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter(Role::Administrateur, 'CONTROLE_ALERTES_VOIR'));
    }

    public function testLeChefDeProjetEstRefuse(): void
    {
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->voter(Role::ChefDeProjet, 'CONTROLE_ALERTES_VOIR'));
    }

    public function testSansSessionLAccesEstRefuse(): void
    {
        self::assertSame(VoterInterface::ACCESS_DENIED, (new ControleAlertesVoter())->vote(new NullToken(), null, ['CONTROLE_ALERTES_VOIR']));
    }

    public function testUnAutreDroitNEstPasDeSaCompetence(): void
    {
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $this->voter(Role::Directeur, 'IMPORTER'));
    }

    private function voter(Role $role, string $attribut): int
    {
        $utilisateur = new UtilisateurSecurise(new Utilisateur('u', 'U', $role));
        $jeton = new UsernamePasswordToken($utilisateur, 'main', $utilisateur->getRoles());

        return (new ControleAlertesVoter())->vote($jeton, null, [$attribut]);
    }
}
