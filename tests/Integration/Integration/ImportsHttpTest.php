<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\Source;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Field\FileFormField;
use Symfony\Component\DomCrawler\Form;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// Droits, dépôt, rejets et suivi de l'écran et de l'API : mêmes handlers, mêmes réponses (CA-1, CA-3, CA-4).
final class ImportsHttpTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const string CLIENTS = "cle_source;nom\nK1;Client Alpha\nK2;Client Beta\n";

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist(new Source(Uuid::v7()->toRfc4122(), 'csv_everwin', 'Export CSV Everwin'));
        $entityManager->flush();
        $this->nettoyerLeStockage();
    }

    protected function tearDown(): void
    {
        $this->nettoyerLeStockage();
        parent::tearDown();
    }

    public function testSansSessionLApiRepond401EnProblemJson(): void
    {
        $this->deposerParApi(self::CLIENTS);

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testUnChefDeProjetEstRefuseParLApiEtParLEcran(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->deposerParApi(self::CLIENTS);
        self::assertResponseStatusCodeSame(403);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        $this->client->request('GET', '/api/v1/imports/' . Uuid::v7()->toRfc4122(), server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/imports');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('POST', '/imports');
        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->compter('import'));
    }

    public function testLeDepotParLApiRepond202PuisLeSuiviMontreLImportApplique(): void
    {
        $this->ouvrirSession('admin');

        $this->deposerParApi(self::CLIENTS);

        self::assertResponseStatusCodeSame(202);
        $depot = $this->json();
        self::assertSame('recu', $depot['statut']);
        self::assertSame('Reçu, en attente de traitement', $depot['libelleStatut']);
        self::assertSame('/api/v1/imports/' . $this->champ('id', $depot), $depot['suivi']);
        self::assertSame(0, $this->compter('client'), 'Rien n\'est écrit avant le passage du worker.');
        self::assertCount(1, glob($this->dossier() . '/*') ?: []);

        $this->traiterLaFile();

        $this->client->request('GET', '/api/v1/imports/' . $this->champ('id', $depot), server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $suivi = $this->json();
        self::assertSame('applique', $suivi['statut']);
        self::assertSame(2, $suivi['lignes']);
        self::assertSame(0, $suivi['nombreAnomalies']);
        self::assertSame(2, $this->compter('client'));
        self::assertSame([], glob($this->dossier() . '/*'), 'Le fichier est supprimé après traitement.');
    }

    // US-005 CA-4
    public function testUnSecondDepotPendantUnImportEnCoursEstRefuseEn409ParLApiEtParLEcran(): void
    {
        $this->ouvrirSession('admin');
        $this->deposerParApi(self::CLIENTS);
        self::assertResponseStatusCodeSame(202);

        $this->deposerParApi("cle_source;nom\nK9;Client Neuf\n");

        self::assertResponseStatusCodeSame(409);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertStringContainsString('csv_everwin', $this->champ('detail'));

        $this->client->request('GET', '/imports');
        $formulaire = $this->client->getCrawler()->selectButton('Déposer')->form(['source' => 'csv_everwin', 'type' => 'clients']);
        $this->televerser($formulaire, $this->fichierTemporaire("cle_source;nom\nK8;Autre\n", 'autre.csv'));
        $this->client->submit($formulaire);

        self::assertResponseStatusCodeSame(409);
        self::assertSelectorTextContains('[role=alert]', 'en cours');
        self::assertSame(1, $this->compter('import'));
        self::assertCount(1, glob($this->dossier() . '/*') ?: []);
    }

    public function testUnFichierSansLesEnTetesAttendusEstRefuseEn422SansRienEcrire(): void
    {
        $this->ouvrirSession('admin');

        $this->deposerParApi("id,nom\n1,Alpha\n");

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertStringContainsString('En-têtes manquants : cle_source, nom', $this->champ('detail'));
        $this->verifierRienEcrit();
    }

    public function testUnFichierDePlusDe10MoEstRefuseEn422SansRienEcrire(): void
    {
        $this->ouvrirSession('admin');
        $chemin = $this->fichierTemporaire(self::CLIENTS);
        (new \SplFileObject($chemin, 'r+'))->ftruncate(10 * 1024 * 1024 + 1);

        $this->client->request('POST', '/api/v1/imports', ['source' => 'csv_everwin', 'type' => 'clients'], ['fichier' => new UploadedFile($chemin, 'gros.csv', 'text/csv', null, true)], $this->entetesMultipart());

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('10 Mo', $this->champ('detail'));
        $this->verifierRienEcrit();
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function depotsInvalides(): iterable
    {
        yield 'source inconnue' => [['source' => 'inconnue', 'type' => 'clients'], 'Aucune source'];
        yield 'type inconnu' => [['source' => 'csv_everwin', 'type' => 'factures'], 'Type d\'objet inconnu'];
    }

    /** @param array<string, string> $champs */
    #[\PHPUnit\Framework\Attributes\DataProvider('depotsInvalides')]
    public function testUneSourceOuUnTypeInconnusSontRefuses(array $champs, string $message): void
    {
        $this->ouvrirSession('admin');
        $chemin = $this->fichierTemporaire(self::CLIENTS);

        $this->client->request('POST', '/api/v1/imports', $champs, ['fichier' => new UploadedFile($chemin, 'x.csv', 'text/csv', null, true)], $this->entetesMultipart());

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString($message, $this->champ('detail'));
        $this->verifierRienEcrit();
    }

    public function testUnFichierQuiNEstPasUnCsvEstRefuse(): void
    {
        $this->ouvrirSession('admin');
        $chemin = $this->fichierTemporaire('<?php echo 1;');

        $this->client->request('POST', '/api/v1/imports', ['source' => 'csv_everwin', 'type' => 'clients'], ['fichier' => new UploadedFile($chemin, 'x.php', 'text/csv', null, true)], $this->entetesMultipart());

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('CSV', $this->champ('detail'));
        $this->verifierRienEcrit();
    }

    public function testUnDepotSansFichierEstRefuse(): void
    {
        $this->ouvrirSession('admin');

        $this->client->request('POST', '/api/v1/imports', ['source' => 'csv_everwin', 'type' => 'clients'], [], $this->entetesMultipart());

        self::assertResponseStatusCodeSame(422);
        $this->verifierRienEcrit();
    }

    public function testUnImportInconnuOuMalFormeRepond404(): void
    {
        $this->ouvrirSession('admin');

        foreach (['/api/v1/imports/' . Uuid::v7()->toRfc4122(), '/api/v1/imports/pas-un-uuid'] as $chemin) {
            $this->client->request('GET', $chemin, server: ['HTTP_ACCEPT' => 'application/json']);
            self::assertResponseStatusCodeSame(404);
            self::assertResponseHeaderSame('content-type', 'application/problem+json');
        }
    }

    public function testLEcranDeDepotPresenteLeFormulaireAccessible(): void
    {
        $this->ouvrirSession('admin');

        $this->client->request('GET', '/imports');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form[enctype="multipart/form-data"] input[type=file][name=fichier][required]');
        self::assertSelectorExists('label[for=champ-fichier]');
        self::assertSelectorExists('label[for=champ-source]');
        self::assertSelectorExists('select[name=type] option[value=temps]');
        self::assertSelectorExists('select[name=source] option[value=csv_everwin]');
        self::assertSelectorExists('nav a[aria-current=page]');
        self::assertSelectorTextContains('nav', 'Imports');
    }

    public function testLEcranDeposeSuitEtMontreLesAnomalies(): void
    {
        $this->ouvrirSession('admin');
        $this->client->request('GET', '/imports');
        $formulaire = $this->client->getCrawler()->selectButton('Déposer')->form(['source' => 'csv_everwin', 'type' => 'clients']);
        $this->televerser($formulaire, $this->fichierTemporaire("cle_source;nom\nK1;Client Alpha\nK2;\nK3;Client Gamma\n", 'clients.csv'));

        $this->client->submit($formulaire);

        self::assertResponseStatusCodeSame(303);
        $this->traiterLaFile();
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('[data-statut]', 'Appliqué');
        self::assertSelectorTextSame('[data-lignes]', '3');
        self::assertSelectorTextContains('#titre-anomalies', '(1)');
        self::assertSelectorTextContains('[data-anomalie]', 'Colonne « nom »');
        self::assertSelectorTextContains('[data-anomalie]', 'Format');

        $this->client->request('GET', '/imports');
        self::assertSelectorTextContains('tbody tr', 'Appliqué');
    }

    public function testLEcranRefuseUnFichierInvalideAvecUnMessageClair(): void
    {
        $this->ouvrirSession('admin');
        $this->client->request('GET', '/imports');
        $formulaire = $this->client->getCrawler()->selectButton('Déposer')->form(['source' => 'csv_everwin', 'type' => 'clients']);
        $this->televerser($formulaire, $this->fichierTemporaire("a,b\n1,2\n", 'mauvais.csv'));

        $this->client->submit($formulaire);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role=alert]', 'En-têtes manquants');
        $this->verifierRienEcrit();
    }

    public function testLEcranRefuseUnJetonCsrfInvalide(): void
    {
        $this->ouvrirSession('admin');

        $this->client->request('POST', '/imports', ['source' => 'csv_everwin', 'type' => 'clients', '_csrf_token' => 'faux']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role=alert]', 'expiré');
        $this->verifierRienEcrit();
    }

    public function testLeSuiviDUnImportInconnuRepond404(): void
    {
        $this->ouvrirSession('admin');

        $this->client->request('GET', '/imports/' . Uuid::v7()->toRfc4122());

        self::assertResponseStatusCodeSame(404);
    }

    private function ouvrirSession(string $code): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $code]);
        self::assertResponseStatusCodeSame(201);
    }

    private function deposerParApi(string $contenu): void
    {
        $this->client->request(
            'POST',
            '/api/v1/imports',
            ['source' => 'csv_everwin', 'type' => 'clients'],
            ['fichier' => new UploadedFile($this->fichierTemporaire($contenu), 'clients.csv', 'text/csv', null, true)],
            $this->entetesMultipart(),
        );
    }

    /** @return array<string, string> */
    private function entetesMultipart(): array
    {
        return ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'multipart/form-data'];
    }

    /** Joue ce que ferait le service « worker » : consomme la file « async » du noyau courant. */
    private function traiterLaFile(): void
    {
        $transport = self::getContainer()->get('test.messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        $handler = self::getContainer()->get(ImporterLotHandler::class);
        $messages = $transport->getSent();
        self::assertCount(1, $messages);
        $message = $messages[0]->getMessage();
        self::assertInstanceOf(ImporterLot::class, $message);

        $handler($message);
    }

    private function verifierRienEcrit(): void
    {
        self::assertSame(0, $this->compter('import'));
        self::assertSame(0, $this->compter('anomalie'));
        self::assertSame(0, $this->compter('client'));
        self::assertSame([], glob($this->dossier() . '/*') ?: []);
        $transport = self::getContainer()->get('test.messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        self::assertSame([], $transport->getSent());
    }

    private function televerser(Form $formulaire, string $chemin): void
    {
        $champ = $formulaire->get('fichier');
        \assert($champ instanceof FileFormField);
        $champ->upload($chemin);
    }

    /** @param array<string, mixed>|null $donnees */
    private function champ(string $nom, ?array $donnees = null): string
    {
        $valeur = ($donnees ?? $this->json())[$nom] ?? null;

        return \is_string($valeur) ? $valeur : '';
    }

    /** @return array<string, mixed> */
    private function json(): array
    {
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        \assert(\is_array($donnees));

        /** @var array<string, mixed> $donnees */
        return $donnees;
    }

    private function compter(string $table): int
    {
        $nombre = self::getContainer()->get(Connection::class)->fetchOne(\sprintf('SELECT COUNT(*) FROM %s', $table));

        return \is_int($nombre) ? $nombre : 0;
    }

    private function fichierTemporaire(string $contenu, string $nom = 'clients.csv'): string
    {
        $dossier = sys_get_temp_dir() . '/depot-' . bin2hex(random_bytes(4));
        mkdir($dossier);
        $chemin = $dossier . '/' . $nom;
        file_put_contents($chemin, $contenu);

        return $chemin;
    }

    private function dossier(): string
    {
        return self::getContainer()->getParameter('kernel.project_dir') . '/var/imports/test' . (getenv('TEST_TOKEN') ?: '');
    }

    private function nettoyerLeStockage(): void
    {
        foreach (glob($this->dossier() . '/*') ?: [] as $fichier) {
            unlink($fichier);
        }
    }
}
