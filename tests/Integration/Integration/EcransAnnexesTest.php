<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Integration\Domain\Import;
use App\Integration\Domain\Source;
use App\Integration\Domain\TypeObjet;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-036 : connexion, accueil de l'administration, imports et correspondances dans la charte (composants Twig, statuts icône + texte).
final class EcransAnnexesTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Administrateur démo', 'role' => Role::Administrateur]);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille Roux', 'role' => Role::ChefDeProjet]);
    }

    public function testLaConnexionListeLesProfilsAvecAvatarNomRoleEtContinuer(): void
    {
        $this->client->request('GET', '/connexion');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'Connexion');
        self::assertSelectorTextContains('fieldset legend', 'Profil simulé');
        self::assertSelectorCount(2, 'fieldset form button[type=submit] .avatar');
        self::assertSelectorTextContains('fieldset', 'Chef de projet');
        self::assertSelectorTextContains('fieldset', 'Continuer');
        self::assertSelectorTextContains('main', 'Données fictives');
    }

    public function testLaConnexionRefuseUnProfilAvecUneAlerteAnnoncee(): void
    {
        $this->client->request('GET', '/connexion?erreur=1');

        self::assertSelectorExists('[role=alert].bandeau--erreur');
    }

    public function testLAccueilDeLAdministrationMontreLesIndicateursEtLesAccesSansChiffreInvente(): void
    {
        $this->ouvrirSession('admin');

        $this->client->request('GET', '/accueil');

        self::assertSelectorTextSame('h1', 'Administration');
        self::assertSelectorExists('[data-accueil=ADMIN]');
        self::assertSelectorTextContains('.kpi--absent', 'Aucun import');
        self::assertSelectorTextContains('main', 'Imports en cours');
        self::assertSelectorExists('main a[href="/imports"]');
        self::assertSelectorExists('main a[href="/correspondances"]');
    }

    public function testLAccueilDeLAdministrationResumeLaDerniereImportation(): void
    {
        $this->ouvrirSession('admin');
        $this->unImport('applique');

        $this->client->request('GET', '/accueil');

        self::assertSelectorNotExists('.kpi--absent');
        self::assertSelectorExists('.kpi .badge--sous-controle');
        self::assertSelectorTextContains('main', 'Identifiants à rattacher');
    }

    public function testLesImportsUtilisentLesComposantsDeLaCharte(): void
    {
        $this->ouvrirSession('admin');
        $this->unImport('applique');
        $this->unImport('rejete');

        $this->client->request('GET', '/imports');

        self::assertSelectorTextSame('h1', 'Imports');
        self::assertAnySelectorTextContains('.panneau h2', 'Déposer un fichier');
        self::assertSelectorExists('form .champ select[name=source]');
        self::assertSelectorExists('table.table-donnees');
        self::assertSelectorExists('table.table-donnees td .badge--sous-controle svg[aria-hidden=true]');
        self::assertSelectorExists('table.table-donnees td .badge--critique svg[aria-hidden=true]');
        self::assertSelectorTextContains('.badge--critique', 'Rejeté');
    }

    public function testUnImportRejeteAffichePartoutUnBadgeAvecTexteEtIcone(): void
    {
        $this->ouvrirSession('admin');
        $id = $this->unImport('rejete');

        $this->client->request('GET', '/imports/' . $id);

        self::assertSelectorTextSame('turbo-frame#suivi-import [data-statut] .badge--critique', 'Rejeté');
        self::assertSelectorExists('turbo-frame#suivi-import [data-statut] svg[aria-hidden=true]');
    }

    public function testLeSuiviEstUnCadreTurboQuiSeRafraichitTantQueLImportEstEnCours(): void
    {
        $this->ouvrirSession('admin');
        $id = $this->unImport('recu');

        $this->client->request('GET', '/imports/' . $id);

        self::assertSelectorExists('turbo-frame#suivi-import[data-controller=suivi-import][data-suivi-import-url-value="/imports/' . $id . '"]');
        self::assertSelectorExists('turbo-frame#suivi-import #titre-anomalies');
        self::assertSelectorExists('turbo-frame#suivi-import a[href="/imports/' . $id . '"]');
        self::assertSelectorExists('turbo-frame#suivi-import [data-suivi-termine="non"]');
    }

    public function testLeSuiviTermineNeSeRafraichitPlus(): void
    {
        $this->ouvrirSession('admin');
        $id = $this->unImport('applique');

        $this->client->request('GET', '/imports/' . $id);

        self::assertSelectorExists('turbo-frame#suivi-import [data-suivi-termine="oui"]');
        self::assertSelectorNotExists('turbo-frame#suivi-import [data-suivi-termine="non"]');
    }

    public function testLesCorrespondancesUtilisentLesPanneauxDeLaCharte(): void
    {
        $this->ouvrirSession('admin');

        $this->client->request('GET', '/correspondances');

        self::assertSelectorTextSame('h1', 'Correspondances');
        self::assertSelectorCount(3, 'main .panneau');
        self::assertSelectorExists('main .panneau form .champ select[name=source]');
        self::assertSelectorTextContains('main', 'Aucune correspondance pour le moment.');
    }

    public function testLeControleurDeSuiviExisteEtSArreteQuandLImportEstTermine(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../../../assets/controllers/suivi_import_controller.js');

        self::assertStringContainsString('data-suivi-termine', $source);
        self::assertStringContainsString('clearInterval', $source);
        self::assertStringContainsString('reload()', $source);
    }

    /** Crée un import au statut demandé (recu, applique ou rejete) et renvoie son identifiant. */
    private function unImport(string $statut): string
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $source = $entityManager->getRepository(Source::class)->findOneBy(['code' => 'csv_everwin']) ?? new Source(Uuid::v7()->toRfc4122(), 'csv_everwin', 'Outil de temps');
        $entityManager->persist($source);
        $import = Import::recevoir(Uuid::v7()->toRfc4122(), $source, TypeObjet::Temps, new \DateTimeImmutable());
        match ($statut) {
            'applique' => $import->appliquer(412, new \DateTimeImmutable()),
            'rejete' => $import->rejeter(),
            default => null,
        };
        $entityManager->persist($import);
        $entityManager->flush();

        return $import->id;
    }

    private function ouvrirSession(string $code): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $code]);
        self::assertResponseStatusCodeSame(201);
    }
}
