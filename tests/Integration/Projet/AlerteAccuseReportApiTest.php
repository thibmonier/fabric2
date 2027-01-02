<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\ReportAlerte;
use App\Tests\Support\Projet\BaseAlertes;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-054 CA-1, CA-2, CA-4 à CA-6 : POST /alertes/{id}/accuse-reception, POST et DELETE /alertes/{id}/report ; mêmes handlers et mêmes droits que l'écran (horloge figée au 16/12/2026 à 10:00).
final class AlerteAccuseReportApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private Connection $connexion;
    private string $alerte;
    private string $projet;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->projet = (new BaseProjets($this->connexion))->creerProjet('camille-cp');
        $this->alerte = (new BaseAlertes($this->connexion))->ouvrir($this->projet, 'derive_budget', 'orange', '2026-12-10');
    }

    public function testLeChefDeProjetAccuseReceptionEtLAlerteResteDansLaListe(): void
    {
        $this->session('camille-cp');

        $corps = $this->envoyer('POST', '/accuse-reception');

        self::assertResponseIsSuccessful();
        self::assertIsArray($corps['accusee']);
        self::assertSame('camille-cp', $corps['accusee']['par']);
        self::assertNull($corps['reporteeJusquAu']);
        $liste = $this->lire('/api/v1/alertes');
        self::assertCount(1, $liste);
        self::assertIsArray($liste[0]);
        self::assertIsArray($liste[0]['accusee']);
    }

    public function testAccuserDeuxFoisGardeLePremierAccuse(): void
    {
        $this->session('camille-cp');

        $premier = $this->envoyer('POST', '/accuse-reception');
        $second = $this->envoyer('POST', '/accuse-reception');

        self::assertResponseIsSuccessful();
        self::assertSame($premier['accusee'], $second['accusee']);
    }

    public function testReporterMasqueLAlerteDeLaListeEtLaMontreSousReportees(): void
    {
        $this->session('camille-cp');

        $corps = $this->envoyer('POST', '/report', ['jusquAu' => '2026-12-20']);

        self::assertResponseIsSuccessful();
        self::assertSame(['2026-12-20', 'actif', false], [$corps['reporteeJusquAu'], $corps['etatReport'], $corps['aggravee']]);
        self::assertSame([], $this->lire('/api/v1/alertes'));
        $reportees = $this->lire('/api/v1/alertes?reportees=1');
        self::assertCount(1, $reportees);
        self::assertIsArray($reportees[0]);
        self::assertSame($this->alerte, $reportees[0]['id']);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function refus(): iterable
    {
        yield 'date passée' => [['jusquAu' => '2026-12-15']];
        yield 'date du jour' => [['jusquAu' => '2026-12-16']];
        yield 'à 31 jours' => [['jusquAu' => '2027-01-16']];
        yield 'date absente' => [[]];
        yield 'date illisible' => [['jusquAu' => 'bientôt']];
        yield 'date non textuelle' => [['jusquAu' => 20261220]];
    }

    /** @param array<string, mixed> $corps */
    #[DataProvider('refus')]
    public function testUneDateDeReportInvalideRepond422SurLeChamp(array $corps): void
    {
        $this->session('camille-cp');

        $reponse = $this->envoyer('POST', '/report', $corps);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertIsString($reponse['detail']);
        self::assertStringContainsString('« jusquAu »', $reponse['detail']);
        self::assertNull($this->connexion->fetchOne('SELECT reportee_jusqu_au FROM alerte WHERE id = ?', [$this->alerte]) ?: null);
    }

    public function testUnReportAUnEtTrenteJoursEstAccepte(): void
    {
        $this->session('camille-cp');

        $this->envoyer('POST', '/report', ['jusquAu' => '2026-12-17']);
        self::assertResponseIsSuccessful();
        $this->envoyer('POST', '/report', ['jusquAu' => '2027-01-15']);
        self::assertResponseIsSuccessful();
    }

    public function testUnCorpsQuiNEstPasDuJsonRepond415(): void
    {
        $this->session('camille-cp');

        $this->client->request('POST', '/api/v1/alertes/' . $this->alerte . '/report', ['jusquAu' => '2026-12-20'], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded', 'HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(415);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testLeverLeReportRameneLAlerteDansLaListe(): void
    {
        $this->session('camille-cp');
        $this->envoyer('POST', '/report', ['jusquAu' => '2026-12-20']);

        $this->client->request('DELETE', '/api/v1/alertes/' . $this->alerte . '/report', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(204);
        self::assertCount(1, $this->lire('/api/v1/alertes'));
        self::assertSame([], $this->lire('/api/v1/alertes?reportees=1'));
    }

    public function testUneAlerteAggraveeDepuisLeReportLeDitEtReapparait(): void
    {
        $depot = $this->depot();
        $depot->reporter($this->alerte, new ReportAlerte(new \DateTimeImmutable('2027-01-10'), NiveauAlerte::Orange));
        $depot->actualiser($this->alerte, NiveauAlerte::Rouge, '12.50', '10.00', 'Détail.');
        $depot->leverReportParAggravation($this->alerte, new \DateTimeImmutable('2026-12-16T09:00:00+01:00'));
        $this->session('camille-cp');

        $liste = $this->lire('/api/v1/alertes');

        self::assertCount(1, $liste);
        self::assertIsArray($liste[0]);
        self::assertSame(['aggrave', true], [$liste[0]['etatReport'], $liste[0]['aggravee']]);
    }

    public function testUnReportArriveADateRevientAvecLaMention(): void
    {
        $this->depot()->reporter($this->alerte, new ReportAlerte(new \DateTimeImmutable('2026-12-16'), NiveauAlerte::Orange));
        $this->session('camille-cp');

        $liste = $this->lire('/api/v1/alertes');

        self::assertCount(1, $liste);
        self::assertIsArray($liste[0]);
        self::assertSame(['2026-12-16', 'echu'], [$liste[0]['reporteeJusquAu'], $liste[0]['etatReport']]);
    }

    public function testLeDirecteurVoitLesReporteesMaisNeTraitePas(): void
    {
        $this->depot()->reporter($this->alerte, new ReportAlerte(new \DateTimeImmutable('2026-12-20'), NiveauAlerte::Orange));
        $this->session('dominique-dp');

        self::assertCount(1, $this->lire('/api/v1/alertes'));
        $this->envoyer('POST', '/accuse-reception');
        self::assertResponseStatusCodeSame(403);
        $this->envoyer('POST', '/report', ['jusquAu' => '2026-12-22']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testLAlerteDUnProjetHorsPerimetreEstIntrouvableEnEcritureComme(): void
    {
        // Le chef d'un autre projet ne la voit pas (404) ; l'administrateur la voit sans pouvoir la traiter (403).
        foreach (['alex-cp' => 404, 'admin' => 403] as $profil => $statut) {
            $this->session($profil);
            $this->envoyer('POST', '/accuse-reception');
            self::assertResponseStatusCodeSame($statut);
            $this->envoyer('POST', '/report', ['jusquAu' => '2026-12-20']);
            self::assertResponseStatusCodeSame($statut);
            $this->client->request('DELETE', '/api/v1/alertes/' . $this->alerte . '/report', server: ['HTTP_ACCEPT' => 'application/json']);
            self::assertResponseStatusCodeSame($statut);
        }
        self::assertSame(0, $this->connexion->fetchOne('SELECT COUNT(*) FROM alerte WHERE accusee_par IS NOT NULL OR reportee_jusqu_au IS NOT NULL'));
    }

    public function testUneAlerteInconnueRepond404EtSansSessionRepond401(): void
    {
        $this->session('camille-cp');
        $this->envoyer('POST', '/accuse-reception', [], '0194f1c2-ffff-7000-8000-000000000001');
        self::assertResponseStatusCodeSame(404);

        $this->client->getCookieJar()->clear();
        $this->envoyer('POST', '/accuse-reception');
        self::assertResponseStatusCodeSame(401);
    }

    /**
     * @param array<string, mixed> $corps
     *
     * @return array<string, mixed>
     */
    private function envoyer(string $methode, string $suite, array $corps = [], ?string $id = null): array
    {
        $this->client->request($methode, '/api/v1/alertes/' . ($id ?? $this->alerte) . $suite, server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], content: json_encode($corps, JSON_THROW_ON_ERROR));
        $donnees = json_decode((string) $this->client->getResponse()->getContent() ?: '{}', true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);
        /** @var array<string, mixed> $donnees */

        return $donnees;
    }

    /** @return array<mixed> */
    private function lire(string $chemin): array
    {
        $this->client->request('GET', $chemin, server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        return $donnees;
    }

    private function session(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }

    private function depot(): AlerteRepository
    {
        /** @var AlerteRepository */
        return self::getContainer()->get('test.' . AlerteRepository::class);
    }
}
