<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-067 : POST /api/v1/imports accepte la source `float-people` (même voter, même handler que l'écran, RFC 9457) ; CA-6 et CA-7.
final class ImportFloatPeopleApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const string EXPORT = __DIR__ . '/../../../fixtures/float-people/export-fictif.csv';
    private const string SANS_ENTETE = __DIR__ . '/../../../fixtures/float-people/export-sans-entete.csv';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
    }

    public function testLAdministrateurDeposeLExportEtLaDateDExportDevientLaDateDesDonnees(): void
    {
        $this->ouvrirSession('admin');

        $this->deposer(self::EXPORT, 'affectations');

        self::assertResponseStatusCodeSame(202);
        $this->traiterLaFile();
        self::assertSame('2027-01-02 09:21:00+00', $this->connexion()->fetchOne("SELECT donnees_au::text FROM import WHERE statut = 'applique'"));
    }

    public function testLeMemeExportSeDeposeAussiCommeAbsences(): void
    {
        $this->ouvrirSession('admin');
        $this->deposer(self::EXPORT, 'affectations');
        $this->traiterLaFile();
        $this->viderLaFile();

        $this->deposer(self::EXPORT, 'absences');

        self::assertResponseStatusCodeSame(202);
        self::assertSame(2, $this->connexion()->fetchOne('SELECT COUNT(*) FROM import'));
    }

    public function testRedeposerLExportAuMemeTypeRetrouveLImportSansEnCreerUnAutre(): void
    {
        $this->ouvrirSession('admin');
        $this->deposer(self::EXPORT, 'affectations');
        $this->traiterLaFile();
        $this->viderLaFile();

        $this->deposer(self::EXPORT, 'affectations');

        self::assertResponseStatusCodeSame(202);
        self::assertSame(1, $this->connexion()->fetchOne('SELECT COUNT(*) FROM import'));
    }

    // CA-7
    public function testUnFichierSansEnteteEstRefuseEn422SansRienEcrire(): void
    {
        $this->ouvrirSession('admin');

        $this->deposer(self::SANS_ENTETE, 'affectations');

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertStringNotContainsString('Quenelle', (string) $this->client->getResponse()->getContent());
        self::assertSame(0, $this->connexion()->fetchOne('SELECT COUNT(*) FROM import'));
    }

    public function testUnChefDeProjetEstRefuse(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->deposer(self::EXPORT, 'affectations');

        self::assertResponseStatusCodeSame(403);
    }

    private function ouvrirSession(string $code): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $code]);
        self::assertResponseStatusCodeSame(201);
    }

    private function deposer(string $chemin, string $type): void
    {
        $this->client->request(
            'POST',
            '/api/v1/imports',
            ['source' => 'float-people', 'type' => $type],
            ['fichier' => new UploadedFile($chemin, 'export.csv', 'text/csv', null, true)],
            ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'multipart/form-data'],
        );
    }

    private function traiterLaFile(): void
    {
        $transport = self::getContainer()->get('test.messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        $message = $transport->getSent()[0]->getMessage();
        self::assertInstanceOf(ImporterLot::class, $message);

        (self::getContainer()->get(ImporterLotHandler::class))($message);
    }

    private function viderLaFile(): void
    {
        $transport = self::getContainer()->get('test.messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        $transport->reset();
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
