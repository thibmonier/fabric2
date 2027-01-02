<?php

declare(strict_types=1);

namespace App\Tests\Integration\Parite;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseAlertes;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\ComposantLive;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-054 : accuser et reporter par l'écran ou par l'API donnent le même état, les mêmes refus (mêmes handlers, mêmes voters). Horloge figée au 16/12/2026 à 10:00.
final class AlerteTraitementPariteTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private Connection $connexion;
    private BaseAlertes $alertes;
    private string $projet;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->alertes = new BaseAlertes($this->connexion);
        $this->projet = (new BaseProjets($this->connexion))->creerProjet('camille-cp', '100000', '100');
    }

    public function testAccuserParLEcranEtParLApiLaisseLeMemeEtat(): void
    {
        $ecran = $this->alertes->ouvrir($this->projet, 'derive_budget', 'orange', '2026-12-10');
        $api = $this->alertes->ouvrir($this->projet, 'point_hebdo_manquant', 'orange', '2026-12-10');
        $this->session('camille-cp');

        $this->client->request('GET', '/alertes');
        $this->client->submit($this->client->getCrawler()->filter('[data-alerte="' . $ecran . '"] form[data-accuser] button')->form());
        $this->client->jsonRequest('POST', '/api/v1/alertes/' . $api . '/accuse-reception');

        self::assertSame($this->etat($ecran), $this->etat($api));
        self::assertSame(['camille-cp', true], $this->etat($ecran));
    }

    public function testReporterAuMemeJourParLEcranEtParLApiLaisseLeMemeReport(): void
    {
        $ecran = $this->alertes->ouvrir($this->projet, 'derive_budget', 'orange', '2026-12-10');
        $api = $this->alertes->ouvrir($this->projet, 'point_hebdo_manquant', 'orange', '2026-12-10');
        $this->session('camille-cp');

        $this->client->request('GET', '/alertes/' . $ecran);
        ComposantLive::appeler($this->client, $this->client->getCrawler(), 'reporter', ['date' => '2027-01-05'], 'ReportAlerte');
        $this->client->jsonRequest('POST', '/api/v1/alertes/' . $api . '/report', ['jusquAu' => '2027-01-05']);

        self::assertSame($this->report($ecran), $this->report($api));
        self::assertSame(['2027-01-05', 'orange'], $this->report($ecran));
    }

    public function testUneDateRefuseeLEstParLEcranEtParLApiAvecLeMemeMessage(): void
    {
        $alerte = $this->alertes->ouvrir($this->projet, 'derive_budget', 'orange', '2026-12-10');
        $this->session('camille-cp');

        $this->client->request('GET', '/alertes/' . $alerte);
        ComposantLive::appeler($this->client, $this->client->getCrawler(), 'reporter', ['date' => '2027-03-05'], 'ReportAlerte');
        $message = trim($this->client->getCrawler()->filter('[data-report-erreurs] li')->text());
        $this->client->jsonRequest('POST', '/api/v1/alertes/' . $alerte . '/report', ['jusquAu' => '2027-03-05']);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('entre demain et dans 30 jours', $message);
        self::assertStringContainsString('entre demain et dans 30 jours', (string) $this->client->getResponse()->getContent());
        self::assertSame([null, null], $this->report($alerte));
    }

    public function testUnAutreChefDeProjetEstIntrouvableEtLeDirecteurRefuseEn403PartoutSansRienEcrire(): void
    {
        $alerte = $this->alertes->ouvrir($this->projet, 'derive_budget', 'orange', '2026-12-10');
        foreach (['alex-cp' => 404, 'dominique-dp' => 403] as $profil => $statut) {
            $this->session($profil);
            $this->client->request('POST', '/alertes/' . $alerte . '/accuse-reception', ['_csrf_token' => 'x']);
            self::assertResponseStatusCodeSame($statut);
            $this->client->jsonRequest('POST', '/api/v1/alertes/' . $alerte . '/accuse-reception');
            self::assertResponseStatusCodeSame($statut);
            $this->client->jsonRequest('POST', '/api/v1/alertes/' . $alerte . '/report', ['jusquAu' => '2027-01-05']);
            self::assertResponseStatusCodeSame($statut);
        }

        self::assertSame([null, false], $this->etat($alerte));
        self::assertSame([null, null], $this->report($alerte));
    }

    public function testUneAlerteInconnueEstIntrouvableParLEcranComme(): void
    {
        $this->session('camille-cp');

        $this->client->request('POST', '/alertes/01a2d311-0000-7000-8000-000000000000/accuse-reception', ['_csrf_token' => 'x']);
        self::assertResponseStatusCodeSame(404);
        $this->client->jsonRequest('POST', '/api/v1/alertes/01a2d311-0000-7000-8000-000000000000/accuse-reception');
        self::assertResponseStatusCodeSame(404);
    }

    /** @return array{mixed, bool} */
    private function etat(string $alerte): array
    {
        $ligne = $this->connexion->fetchAssociative('SELECT accusee_par, accusee_le FROM alerte WHERE id = :id', ['id' => $alerte]);
        self::assertIsArray($ligne);

        return [$ligne['accusee_par'], null !== $ligne['accusee_le']];
    }

    /** @return array{mixed, mixed} */
    private function report(string $alerte): array
    {
        $ligne = $this->connexion->fetchAssociative('SELECT reportee_jusqu_au, niveau_au_report FROM alerte WHERE id = :id', ['id' => $alerte]);
        self::assertIsArray($ligne);

        return [$ligne['reportee_jusqu_au'], $ligne['niveau_au_report']];
    }

    private function session(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
