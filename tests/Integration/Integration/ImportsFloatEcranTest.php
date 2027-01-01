<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\TypeObjet;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-024 : la source Float sur l'écran Imports (carte « API · lecture seule », bouton, état d'échec), maquettes imports-float*.
final class ImportsFloatEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
    }

    public function testLaCarteFloatPresenteLaSourceEnLectureSeuleEtLePlanning(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
        $this->client->request('GET', '/imports');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[data-source-float] h2', 'Float');
        self::assertSelectorTextContains('[data-source-float]', 'Lecture seule');
        self::assertSelectorTextContains('[data-source-float]', 'Aucun import');
        self::assertSelectorTextContains('[data-source-float]', 'Chaque jour à 06:00 (Europe/Paris)');
        self::assertSelectorExists('[data-source-float] button:contains("Lancer l’import Float")');
    }

    // US-043 CA-5 : sans FLOAT_ACTIF=1, l'écran annonce la simulation même si un jeton est posé.
    public function testLEcranAnnonceFloatSimuleTantQueLeReelNEstPasActive(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
        $this->client->request('GET', '/imports');

        self::assertSelectorTextContains('[data-source-float] [data-mode-float]', 'Float simulé');
    }

    public function testLEcranAnnonceFloatReelQuandLeJetonEtLActivationSontPoses(): void
    {
        self::ensureKernelShutdown();
        $_SERVER['FLOAT_API_TOKEN'] = $_ENV['FLOAT_API_TOKEN'] = 'jeton-de-test';
        $_SERVER['FLOAT_ACTIF'] = $_ENV['FLOAT_ACTIF'] = '1';

        try {
            $client = self::createClient([], ['HTTPS' => 'on']);
            $client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
            $client->request('GET', '/imports');

            self::assertSelectorTextContains('[data-source-float] [data-mode-float]', 'Float réel');
        } finally {
            unset($_SERVER['FLOAT_API_TOKEN'], $_ENV['FLOAT_API_TOKEN'], $_SERVER['FLOAT_ACTIF'], $_ENV['FLOAT_ACTIF']);
        }
    }

    public function testLeFormulaireDeDepotNeProposePasLaSourceFloat(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
        $crawler = $this->client->request('GET', '/imports');

        self::assertCount(0, $crawler->filter('#champ-source option[value="float_api"]'));
    }

    public function testLeBoutonLanceUnImportFloatPuisRevientSurLEcran(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
        $this->client->request('GET', '/imports');
        $this->client->submit($this->client->getCrawler()->filter('[data-source-float]')->selectButton('Lancer l’import Float')->form());

        self::assertResponseRedirects('/imports', 303);
        $this->client->followRedirect();
        self::assertSame(1, $this->connexion()->fetchOne("SELECT COUNT(*) FROM import i JOIN source s ON s.id = i.source_id WHERE s.code = 'float_api'"));
        self::assertSelectorTextContains('[data-source-float]', 'Reçu');
    }

    public function testUnImportRejeteAfficheLEchecSansJetonEtProposeDeRelancer(): void
    {
        $this->poserUnImportFloat('rejete');
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
        $this->client->request('GET', '/imports');

        self::assertSelectorTextContains('[data-source-float] [role=alert]', 'Float');
        self::assertSelectorTextContains('[data-source-float]', 'Dernier import rejeté');
        self::assertSelectorExists('[data-source-float] button:contains("Relancer l’import Float")');
        self::assertSelectorNotExists('[data-source-float] button:contains("Lancer l’import Float")');
    }

    public function testLeTableauDeSuiviDefileSurUnPetitEcranEtNommeLOrigineFloat(): void
    {
        $this->poserUnImportFloat('applique');
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
        $this->client->request('GET', '/imports');

        self::assertSelectorExists('.table-donnees__zone .table-donnees');
        self::assertSelectorTextContains('.table-donnees tbody', 'API Float');
    }

    // Audit UX 1 et 8 : le lancement est annoncé (role=status), le texte ne promet plus une actualisation, le bouton se met en attente.
    public function testLeLancementEstAnnonceEtLeBoutonAttendLaFinDeLImport(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
        $this->client->request('GET', '/imports');
        $this->client->submit($this->client->getCrawler()->filter('[data-source-float]')->selectButton('Lancer l’import Float')->form());
        $page = $this->client->followRedirect();

        self::assertStringContainsString('Import Float lancé', $page->filter('[role=status][data-flash-float]')->text());
        self::assertCount(1, $page->filter('[role=status][data-flash-float] a[href^="/imports/"]'));
        $bouton = $page->filter('[data-source-float] button[aria-disabled=true]');
        self::assertCount(1, $bouton);
        self::assertSame('En cours', trim($bouton->text()));
        self::assertSame('true', $bouton->attr('aria-busy'));
        self::assertStringNotContainsString('rechargez la page', (string) $this->client->getResponse()->getContent());
    }

    // US-053 CA-3 : l'état de la carte se met à jour sans recharger la page (cadre Turbo rafraîchi tant que l'import tourne, aucun JavaScript maison).
    public function testLaCarteSeMetAJourSansRechargerTantQueLImportTourneEtLeMessageSurvitAuRafraichissement(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
        $this->client->request('GET', '/imports');
        $this->client->submit($this->client->getCrawler()->filter('[data-source-float]')->selectButton('Lancer l’import Float')->form());
        $this->client->followRedirect();

        $page = $this->client->request('GET', '/imports');

        $cadre = $page->filter('[data-source-float] turbo-frame#source-float[data-controller="suivi-import"]');
        self::assertCount(1, $cadre);
        self::assertCount(1, $cadre->filter('[data-suivi-termine="non"]'));
        self::assertSame('/imports', $cadre->attr('data-suivi-import-url-value'));
        self::assertStringContainsString('Import Float lancé', $cadre->filter('[role=status][data-flash-float]')->text());
        self::assertSame('_top', $cadre->filter('[data-flash-float] a')->attr('data-turbo-frame'));
        self::assertSame('_top', $cadre->filter('form.source__action')->attr('data-turbo-frame'));
    }

    public function testLeCadreArreteSonRafraichissementQuandLImportEstTermine(): void
    {
        $this->poserUnImportFloat('applique');

        $page = $this->ouvrirEnAdmin();

        self::assertCount(1, $page->filter('turbo-frame#source-float [data-suivi-termine="oui"]'));
        self::assertCount(0, $page->filter('turbo-frame#source-float[data-controller]'));
    }

    public function testLeBoutonResteActifQuandAucunImportNeTourne(): void
    {
        $this->poserUnImportFloat('applique');
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
        $page = $this->client->request('GET', '/imports');

        self::assertCount(0, $page->filter('[data-source-float] button[aria-disabled=true]'));
        self::assertCount(0, $page->filter('[data-flash-float]'));
    }

    public function testLaCarteFloatNePorteQuUnTitreDeSecondNiveau(): void
    {
        $page = $this->ouvrirEnAdmin();

        self::assertCount(1, $page->filter('[data-source-float] h2'));
        self::assertCount(0, $page->filter('[data-source-float] h1, [data-source-float] h3'));
    }

    public function testUnChefDeProjetNeVoitNiLEcranNiLeBouton(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        $this->client->request('POST', '/imports/float');

        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->connexion()->fetchOne('SELECT COUNT(*) FROM import'));
    }

    private function ouvrirEnAdmin(): \Symfony\Component\DomCrawler\Crawler
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);

        return $this->client->request('GET', '/imports');
    }

    private function poserUnImportFloat(string $statut): void
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $source = self::getContainer()->get(SourceRepository::class)->parCode('float_api') ?? throw new \LogicException('float_api');
        $import = Import::recevoir($imports->prochaineIdentite(), $source, TypeObjet::Affectations, new \DateTimeImmutable());
        $import->valider();
        'applique' === $statut ? $import->appliquer(124, new \DateTimeImmutable()) : $import->rejeter();
        $imports->enregistrer($import);
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
