<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Infrastructure\Security;

use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use App\Acces\Infrastructure\Security\ProjetVoter;
use App\Acces\Infrastructure\Security\UtilisateurSecurise;
use App\Projet\Domain\ProjetConsomme;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class ProjetVoterTest extends TestCase
{
    #[DataProvider('droits')]
    public function testLesDroitsParProfil(Role $role, string $attribut, ?string $chefDuProjet, int $attendu): void
    {
        $sujet = null === $chefDuProjet ? null : new ProjetConsomme('id', 'PRJ', 'Projet', 'Client', 'regie', $chefDuProjet, '1.00');

        self::assertSame($attendu, (new ProjetVoter())->vote($this->jeton($role), $sujet, [$attribut]));
    }

    /** @return iterable<string, array{Role, string, ?string, int}> */
    public static function droits(): iterable
    {
        $accorde = VoterInterface::ACCESS_GRANTED;
        $refuse = VoterInterface::ACCESS_DENIED;

        yield 'CP voit son projet' => [Role::ChefDeProjet, 'PROJET_VOIR', 'u', $accorde];
        yield 'CP ne voit pas le projet d\'un autre' => [Role::ChefDeProjet, 'PROJET_VOIR', 'autre-cp', $refuse];
        yield 'DP voit le projet d\'un CP' => [Role::Directeur, 'PROJET_VOIR', 'autre-cp', $accorde];
        yield 'administrateur lit tous les projets (décision du PO du 02/01/2027)' => [Role::Administrateur, 'PROJET_VOIR', 'autre-cp', $accorde];
        yield 'CP saisit le reste à faire de son projet' => [Role::ChefDeProjet, 'PROJET_SAISIR_RESTE_A_FAIRE', 'u', $accorde];
        yield 'CP ne saisit pas sur le projet d\'un autre' => [Role::ChefDeProjet, 'PROJET_SAISIR_RESTE_A_FAIRE', 'autre-cp', $refuse];
        yield 'DP ne saisit pas le reste à faire' => [Role::Directeur, 'PROJET_SAISIR_RESTE_A_FAIRE', 'u', $refuse];
        yield 'administrateur ne saisit pas le reste à faire' => [Role::Administrateur, 'PROJET_SAISIR_RESTE_A_FAIRE', 'u', $refuse];
        yield 'CP saisit le point hebdomadaire de son projet' => [Role::ChefDeProjet, 'PROJET_SAISIR_POINT_HEBDO', 'u', $accorde];
        yield 'CP ne saisit pas le point d\'un autre' => [Role::ChefDeProjet, 'PROJET_SAISIR_POINT_HEBDO', 'autre-cp', $refuse];
        yield 'DP ne saisit pas le point hebdomadaire' => [Role::Directeur, 'PROJET_SAISIR_POINT_HEBDO', 'u', $refuse];
        yield 'administrateur ne saisit pas le point hebdomadaire' => [Role::Administrateur, 'PROJET_SAISIR_POINT_HEBDO', 'u', $refuse];
        yield 'CP note sur son projet' => [Role::ChefDeProjet, 'PROJET_NOTER', 'u', $accorde];
        yield 'CP ne note pas sur le projet d\'un autre' => [Role::ChefDeProjet, 'PROJET_NOTER', 'autre-cp', $refuse];
        yield 'DP note sur tous les projets' => [Role::Directeur, 'PROJET_NOTER', 'autre-cp', $accorde];
        yield 'administrateur ne note pas' => [Role::Administrateur, 'PROJET_NOTER', 'u', $refuse];
        yield 'CP demande un arbitrage sur son projet' => [Role::ChefDeProjet, 'PROJET_DEMANDER_ARBITRAGE', 'u', $accorde];
        yield 'CP ne demande pas sur le projet d\'un autre' => [Role::ChefDeProjet, 'PROJET_DEMANDER_ARBITRAGE', 'autre-cp', $refuse];
        yield 'DP ne demande pas d\'arbitrage' => [Role::Directeur, 'PROJET_DEMANDER_ARBITRAGE', 'u', $refuse];
        yield 'administrateur ne demande pas d\'arbitrage' => [Role::Administrateur, 'PROJET_DEMANDER_ARBITRAGE', 'u', $refuse];
        yield 'CP déclare un besoin sur son projet' => [Role::ChefDeProjet, 'PROJET_DECLARER_BESOIN', 'u', $accorde];
        yield 'CP ne déclare pas sur le projet d\'un autre' => [Role::ChefDeProjet, 'PROJET_DECLARER_BESOIN', 'autre-cp', $refuse];
        yield 'DP ne déclare pas de besoin' => [Role::Directeur, 'PROJET_DECLARER_BESOIN', 'u', $refuse];
        yield 'administrateur ne déclare pas de besoin' => [Role::Administrateur, 'PROJET_DECLARER_BESOIN', 'u', $refuse];
        yield 'CP gère les risques de son projet' => [Role::ChefDeProjet, 'PROJET_GERER_RISQUES', 'u', $accorde];
        yield 'CP ne gère pas les risques du projet d\'un autre' => [Role::ChefDeProjet, 'PROJET_GERER_RISQUES', 'autre-cp', $refuse];
        yield 'DP lit les risques mais ne les gère pas' => [Role::Directeur, 'PROJET_GERER_RISQUES', 'u', $refuse];
        yield 'administrateur ne gère pas les risques' => [Role::Administrateur, 'PROJET_GERER_RISQUES', 'u', $refuse];
        yield 'DP prépare le point de n\'importe quel projet' => [Role::Directeur, 'PROJET_PREPARER_POINT', 'autre-cp', $accorde];
        yield 'CP ne prépare pas le point, même de son projet' => [Role::ChefDeProjet, 'PROJET_PREPARER_POINT', 'u', $refuse];
        yield 'administrateur ne prépare aucun point (appels IA facturés)' => [Role::Administrateur, 'PROJET_PREPARER_POINT', 'u', $refuse];
        yield 'CP traite les alertes de son projet' => [Role::ChefDeProjet, 'ALERTE_TRAITER', 'u', $accorde];
        yield 'CP ne traite pas les alertes d\'un autre' => [Role::ChefDeProjet, 'ALERTE_TRAITER', 'autre-cp', $refuse];
        yield 'DP lit les alertes sans les traiter' => [Role::Directeur, 'ALERTE_TRAITER', 'u', $refuse];
        yield 'administrateur ne traite pas les alertes' => [Role::Administrateur, 'ALERTE_TRAITER', 'u', $refuse];
        yield 'DP répond sur tous les projets' => [Role::Directeur, 'PROJET_REPONDRE_ARBITRAGE', 'autre-cp', $accorde];
        yield 'CP ne répond pas, même sur son projet' => [Role::ChefDeProjet, 'PROJET_REPONDRE_ARBITRAGE', 'u', $refuse];
        yield 'administrateur ne répond pas' => [Role::Administrateur, 'PROJET_REPONDRE_ARBITRAGE', 'u', $refuse];
        yield 'CP liste' => [Role::ChefDeProjet, 'PROJETS_LISTER', null, $accorde];
        yield 'DP liste' => [Role::Directeur, 'PROJETS_LISTER', null, $accorde];
        yield 'administrateur liste les projets' => [Role::Administrateur, 'PROJETS_LISTER', null, $accorde];
        yield 'CP pilote les projets' => [Role::ChefDeProjet, 'PROJETS_PILOTER', null, $accorde];
        yield 'DP pilote les projets' => [Role::Directeur, 'PROJETS_PILOTER', null, $accorde];
        yield 'administrateur lit sans piloter (accueil et alertes à part)' => [Role::Administrateur, 'PROJETS_PILOTER', null, $refuse];
        yield 'DP voit les décisions à prendre' => [Role::Directeur, 'DECISIONS_VOIR', null, $accorde];
        yield 'CP ne voit pas les décisions à prendre' => [Role::ChefDeProjet, 'DECISIONS_VOIR', null, $refuse];
        yield 'administrateur ne voit pas les décisions à prendre' => [Role::Administrateur, 'DECISIONS_VOIR', null, $refuse];
    }

    public function testSansSessionToutEstRefuse(): void
    {
        $projet = new ProjetConsomme('id', 'PRJ', 'Projet', 'Client', 'regie', 'u', '1.00');

        self::assertSame(VoterInterface::ACCESS_DENIED, (new ProjetVoter())->vote(new NullToken(), $projet, ['PROJET_VOIR']));
        self::assertSame(VoterInterface::ACCESS_DENIED, (new ProjetVoter())->vote(new NullToken(), null, ['PROJETS_LISTER']));
        self::assertSame(VoterInterface::ACCESS_DENIED, (new ProjetVoter())->vote(new NullToken(), $projet, ['PROJET_SAISIR_RESTE_A_FAIRE']));
    }

    public function testVoirSansProjetOuUnAutreDroitNEstPasDeSaCompetence(): void
    {
        $voter = new ProjetVoter();

        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote($this->jeton(Role::Directeur), null, ['PROJET_VOIR']));
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote($this->jeton(Role::Directeur), null, ['IMPORTER']));
    }

    private function jeton(Role $role): TokenInterface
    {
        $utilisateur = new UtilisateurSecurise(new Utilisateur('u', 'U', $role));

        return new UsernamePasswordToken($utilisateur, 'main', $utilisateur->getRoles());
    }
}
