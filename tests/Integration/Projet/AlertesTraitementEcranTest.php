<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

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

// US-054 CA-1 à CA-6 côté écran : accuser, reporter, onglet « Reportées », mentions d'état (horloge figée au 16/12/2026 à 10:00).
final class AlertesTraitementEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private Connection $connexion;
    private string $projet;
    private string $alerte;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->projet = (new BaseProjets($this->connexion))->creerProjet('camille-cp', '100000', '100');
        $this->alerte = (new BaseAlertes($this->connexion))->ouvrir($this->projet, 'derive_budget', 'orange', '2026-12-10');
    }

    public function testLaListeProposeAccuserEtReporterAuChefDeProjetEtDitNonAccusee(): void
    {
        $this->ouvrir('camille-cp', '/alertes');

        $ligne = $this->client->getCrawler()->filter('[data-alertes-ouvertes] [data-alerte="' . $this->alerte . '"]');
        self::assertCount(1, $ligne->filter('form[data-accuser] button'));
        self::assertStringContainsString('Accuser réception', $ligne->filter('form[data-accuser] button')->text());
        self::assertSame('/alertes/' . $this->alerte . '?reporter=1#traitement', $ligne->filter('a[data-reporter]')->attr('href'));
        self::assertStringContainsString('Non accusée', $ligne->filter('[data-etat-alerte]')->text());
    }

    public function testLeDirecteurNeVoitNiAccuserNiReporter(): void
    {
        $this->ouvrir('dominique-dp', '/alertes');

        self::assertCount(0, $this->client->getCrawler()->filter('form[data-accuser], a[data-reporter]'));
        $this->client->request('GET', '/alertes/' . $this->alerte);
        self::assertCount(0, $this->client->getCrawler()->filter('form[data-accuser], [data-live-name-value=ReportAlerte]'));
    }

    public function testAccuserReceptionLaisseL_AlerteDansLaListeAvecLaMentionAccuseeParMoi(): void
    {
        $this->ouvrir('camille-cp', '/alertes');

        $this->client->submit($this->client->getCrawler()->filter('[data-alerte="' . $this->alerte . '"] form[data-accuser] button')->form());
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[data-confirmation-alerte]', 'Réception accusée');
        $ligne = $this->client->getCrawler()->filter('[data-alertes-ouvertes] [data-alerte="' . $this->alerte . '"]');
        self::assertStringContainsString('Accusée par moi le 16/12', $ligne->filter('[data-etat-alerte]')->text());
        self::assertCount(0, $ligne->filter('form[data-accuser]'));
        self::assertSame('camille-cp', $this->connexion->fetchOne('SELECT accusee_par FROM alerte WHERE id = :id', ['id' => $this->alerte]));
    }

    public function testAccuserSansJetonValideEstRefuseSansRienEcrire(): void
    {
        $this->session('camille-cp');

        $this->client->request('POST', '/alertes/' . $this->alerte . '/accuse-reception', ['_csrf_token' => 'faux']);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->connexion->fetchOne('SELECT accusee_par FROM alerte WHERE id = :id', ['id' => $this->alerte]));
    }

    public function testUnChefDeProjetQuiNEstPasResponsableEstRefuseEn403(): void
    {
        $this->ouvrir('camille-cp', '/alertes');
        $jeton = (string) $this->client->getCrawler()->filter('form[data-accuser] input[name=_csrf_token]')->attr('value');
        $this->session('alex-cp');

        $this->client->request('POST', '/alertes/' . $this->alerte . '/accuse-reception', ['_csrf_token' => $jeton]);

        self::assertResponseStatusCodeSame(403);
        self::assertNull($this->connexion->fetchOne('SELECT accusee_par FROM alerte WHERE id = :id', ['id' => $this->alerte]));
    }

    public function testReporterDepuisLeDetailMasqueLAlerteEtLaMontreSousReportees(): void
    {
        $this->ouvrir('camille-cp', '/alertes/' . $this->alerte);

        $this->reporter('2026-12-20');

        self::assertResponseIsSuccessful();
        self::assertSame('2026-12-20', $this->connexion->fetchOne('SELECT reportee_jusqu_au FROM alerte WHERE id = :id', ['id' => $this->alerte]));
        $this->client->request('GET', '/alertes');
        self::assertCount(0, $this->client->getCrawler()->filter('[data-alertes-ouvertes] [data-alerte]'));
        self::assertSelectorTextContains('[data-onglet="reportees"]', '(1)');
        $this->client->request('GET', '/alertes?onglet=reportees');
        $ligne = $this->client->getCrawler()->filter('[data-alertes-reportees] [data-alerte="' . $this->alerte . '"]');
        self::assertCount(1, $ligne);
        self::assertStringContainsString('20/12', $ligne->text());
    }

    public function testUneDateTropLointaineAfficheLeMessageSurLeChampSansRienEnregistrer(): void
    {
        $this->ouvrir('camille-cp', '/alertes/' . $this->alerte);

        $this->reporter('2027-03-05');

        self::assertSelectorTextContains('[data-report-erreurs]', 'entre demain et dans 30 jours');
        self::assertSelectorExists('#champ-report-date[aria-invalid=true]');
        self::assertNull($this->connexion->fetchOne('SELECT reportee_jusqu_au FROM alerte WHERE id = :id', ['id' => $this->alerte]));
    }

    public function testUneDateAbsenteEstRefuseeSurLeChamp(): void
    {
        $this->ouvrir('camille-cp', '/alertes/' . $this->alerte);

        $this->reporter('');

        self::assertSelectorTextContains('[data-report-erreurs]', 'obligatoire');
    }

    public function testUnChoixRapideRemplitLaDateDeRetour(): void
    {
        $this->ouvrir('camille-cp', '/alertes/' . $this->alerte);

        ComposantLive::appeler($this->client, $this->client->getCrawler(), 'choisir', [], 'ReportAlerte', ['jours' => '7']);

        self::assertSame('2026-12-23', $this->client->getCrawler()->filter('#champ-report-date')->attr('value'));
    }

    public function testAnnulerLeReportRemetLAlerteDansLaListe(): void
    {
        $this->connexion->update('alerte', ['reportee_jusqu_au' => '2026-12-20', 'niveau_au_report' => 'orange'], ['id' => $this->alerte]);
        $this->ouvrir('camille-cp', '/alertes?onglet=reportees');

        $this->client->submit($this->client->getCrawler()->filter('[data-alertes-reportees] form[data-lever-report] button')->form());
        $this->client->followRedirect();

        self::assertNull($this->connexion->fetchOne('SELECT reportee_jusqu_au FROM alerte WHERE id = :id', ['id' => $this->alerte]));
        $this->client->request('GET', '/alertes');
        self::assertCount(1, $this->client->getCrawler()->filter('[data-alertes-ouvertes] [data-alerte="' . $this->alerte . '"]'));
    }

    public function testUneAlerteRevenueALaDateDitReportee(): void
    {
        $this->connexion->update('alerte', ['reportee_jusqu_au' => '2026-12-15', 'niveau_au_report' => 'orange'], ['id' => $this->alerte]);

        $this->ouvrir('camille-cp', '/alertes');

        self::assertSelectorTextContains('[data-alertes-ouvertes] [data-alerte] [data-etat-alerte]', 'Reportée jusqu\'au 15/12, de retour');
    }

    public function testUneAlerteAggraveeApresSonReportRevientEtGardeLaMention(): void
    {
        $this->connexion->update('alerte', ['niveau' => 'rouge', 'reportee_jusqu_au' => '2026-12-25', 'niveau_au_report' => 'orange'], ['id' => $this->alerte]);

        $this->ouvrir('camille-cp', '/alertes');

        self::assertSelectorTextContains('[data-alertes-ouvertes] [data-alerte] [data-etat-alerte]', 'Aggravée depuis le report');
        $this->client->request('GET', '/alertes/' . $this->alerte);
        self::assertSelectorTextContains('[data-traitement]', 'Aggravée depuis le report');
    }

    public function testLeDetailDitReportJusquauEtProposeAnnuler(): void
    {
        $this->connexion->update('alerte', ['reportee_jusqu_au' => '2026-12-20', 'niveau_au_report' => 'orange'], ['id' => $this->alerte]);

        $this->ouvrir('camille-cp', '/alertes/' . $this->alerte);

        self::assertSelectorTextContains('[data-traitement]', 'Reportée jusqu\'au 20/12');
        self::assertSelectorExists('[data-traitement] form[data-lever-report] button');
    }

    public function testLOngletReporteesSansAlerteDitQuAucuneNEstReportee(): void
    {
        $this->ouvrir('camille-cp', '/alertes?onglet=reportees');

        self::assertSelectorTextContains('[data-reportees-vide]', 'Aucune alerte reportée');
    }

    public function testLAccueilDuChefDeProjetProposeAccuserEtReporter(): void
    {
        $this->ouvrir('camille-cp', '/accueil');

        self::assertSelectorExists('[data-alertes] [data-alerte="' . $this->alerte . '"] form[data-accuser] button');
        self::assertSelectorExists('[data-alertes] [data-alerte="' . $this->alerte . '"] a[data-reporter]');
        self::assertSelectorTextContains('[data-alertes] [data-alerte] [data-etat-alerte]', 'Non accusée');
    }

    private function reporter(string $date): void
    {
        ComposantLive::appeler($this->client, $this->client->getCrawler(), 'reporter', ['date' => $date], 'ReportAlerte');
    }

    private function ouvrir(string $profil, string $chemin): void
    {
        $this->session($profil);
        $this->client->request('GET', $chemin);
        self::assertResponseIsSuccessful();
    }

    private function session(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
