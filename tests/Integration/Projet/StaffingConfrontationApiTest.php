<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Projet\Application\Staffing\ConfronterStaffingHandler;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-061 : GET /api/v1/projets/{id}/staffing expose ecartResteAFaire et dateFinResultante (CA-1 à CA-5) sur PostgreSQL réel, même handler que l'écran.
final class StaffingConfrontationApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private Connection $connexion;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testL_EcartDonneLeFermeSeulPuisAvecLeProvisoire(): void
    {
        $projet = $this->projetAvecResteAFaire('26');
        $julie = $this->base->creerCollaborateur('dev_back');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(0), '5.5');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(1), '5', 'provisoire');
        $this->ouvrirSession('camille-cp');

        $staffing = $this->staffing($projet);

        $ecart = $staffing['ecartResteAFaire'];
        self::assertIsArray($ecart);
        self::assertSame(['26.00', '5.50', '5.00', '20.50', '15.50', false], [$ecart['resteAFaire'], $ecart['affecteFerme'], $ecart['affecteProvisoire'], $ecart['ecartFerme'], $ecart['ecartAvecProvisoire'], $ecart['couvert']]);
        self::assertArrayNotHasKey('dateFinResultante', $staffing, 'Non couvert : aucune date inventée.');
        self::assertSame('15.50', $ecart['manque']);
    }

    public function testParitéAvecLeHandlerDeLEcran(): void
    {
        $projet = $this->projetAvecResteAFaire('26');
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('qa'), self::lundi(2), '4');
        $this->ouvrirSession('camille-cp');

        $ecart = $this->staffing($projet)['ecartResteAFaire'];
        $confrontation = self::getContainer()->get(ConfronterStaffingHandler::class)($projet);

        self::assertIsArray($ecart);
        self::assertSame([$confrontation->ecart?->ecartFermeTexte(), $confrontation->ecart?->ecartAvecProvisoireTexte()], [$ecart['ecartFerme'], $ecart['ecartAvecProvisoire']]);
    }

    public function testLaFinEstLaSemaineOuLeCumulAtteintLeResteAFaireEtSonEcartAvecLeContrat(): void
    {
        $projet = $this->projetAvecResteAFaire('10');
        $julie = $this->base->creerCollaborateur('dev_back');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(0), '5');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(1), '3');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(2), '4', 'provisoire');
        $this->connexion->update('projet', ['fin_prevue' => self::lundi(1)], ['id' => $projet]);
        $this->ouvrirSession('camille-cp');

        $staffing = $this->staffing($projet);

        self::assertSame(self::lundi(2), $staffing['dateFinResultante']);
        $ecart = $staffing['ecartResteAFaire'];
        self::assertIsArray($ecart);
        self::assertSame([true, self::lundi(1), 1], [$ecart['couvert'], $ecart['finContractuelle'], $ecart['ecartSemainesFinContractuelle']]);
    }

    public function testUnStaffingQuiNAtteintJamaisLeResteAFaireDitCombienIlManque(): void
    {
        $projet = $this->projetAvecResteAFaire('146');
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('qa'), self::lundi(0), '120');
        $this->ouvrirSession('camille-cp');

        $staffing = $this->staffing($projet);

        $ecart = $staffing['ecartResteAFaire'];
        self::assertIsArray($ecart);
        self::assertSame(['26.00', '26.00', false, '26.00'], [$ecart['ecartFerme'], $ecart['ecartAvecProvisoire'], $ecart['couvert'], $ecart['manque']]);
        self::assertArrayNotHasKey('dateFinResultante', $staffing);
    }

    public function testSansResteAFaireSaisiLaConfrontationEstAbsenteJamaisZero(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('qa'), self::lundi(0), '5');
        $this->ouvrirSession('camille-cp');

        $staffing = $this->staffing($projet);

        self::assertArrayNotHasKey('ecartResteAFaire', $staffing);
        self::assertArrayNotHasKey('dateFinResultante', $staffing);
    }

    public function testLesAffectationsAuDela26SemainesNeComptentPas(): void
    {
        $projet = $this->projetAvecResteAFaire('10');
        $qa = $this->base->creerCollaborateur('qa');
        $this->base->ajouterAffectation($projet, $qa, self::lundi(25), '4');
        $this->base->ajouterAffectation($projet, $qa, self::lundi(26), '6');
        $this->ouvrirSession('camille-cp');

        $ecart = $this->staffing($projet)['ecartResteAFaire'];

        self::assertIsArray($ecart);
        self::assertSame('6.00', $ecart['ecartFerme']);
    }

    public function testLeDirecteurLitLaConfrontationEtLeChefDUnAutreProjetEstRefuse(): void
    {
        $projet = $this->projetAvecResteAFaire('10');

        $this->ouvrirSession('dominique-dp');
        self::assertArrayHasKey('ecartResteAFaire', $this->staffing($projet));

        $this->ouvrirSession('alex-cp');
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/staffing', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(403);
    }

    private function projetAvecResteAFaire(string $jours): string
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterResteAFaire($this->base->creerLot($projet, '200'), $jours);

        return $projet;
    }

    /** @return array<string, mixed> */
    private function staffing(string $projet): array
    {
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/staffing', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var array<string, mixed> $donnees */
        return $donnees;
    }

    private static function lundi(int $decalage): string
    {
        return HorlogeFigee::relatif('monday this week')->modify(\sprintf('+%d weeks', $decalage))->format('Y-m-d');
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
