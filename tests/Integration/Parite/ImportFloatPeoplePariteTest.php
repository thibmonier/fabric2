<?php

declare(strict_types=1);

namespace App\Tests\Integration\Parite;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Field\FileFormField;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-067, API-01 : le dépôt de l'export Float par l'écran (un dépôt) et par l'API (un dépôt par type) crée les mêmes imports ; mêmes handlers, même droit.
final class ImportFloatPeoplePariteTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const string EXPORT = __DIR__ . '/../../../fixtures/float-people/export-fictif.csv';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
    }

    public function testLEcranEtLApiCreentLesMemesImports(): void
    {
        $this->ouvrirSession('admin');
        $this->deposerParLEcran();
        $ecran = $this->imports();
        $this->connexion()->executeStatement('DELETE FROM import');

        foreach (['affectations', 'absences'] as $type) {
            $this->deposerParLApi($type);
            self::assertResponseStatusCodeSame(202);
        }

        self::assertCount(2, $ecran);
        self::assertSame($ecran, $this->imports());
    }

    public function testLeChefDeProjetNePeutDeposerNiParLEcranNiParLApi(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->client->request('POST', '/imports/float-csv', files: ['fichier' => new UploadedFile(self::EXPORT, 'export.csv', 'text/csv', null, true)]);
        $ecran = $this->client->getResponse()->getStatusCode();
        $this->deposerParLApi('affectations');

        self::assertSame(403, $ecran);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->connexion()->fetchOne('SELECT COUNT(*) FROM import'));
    }

    public function testLeResumeDeLEcranNommeLOrganisationEtLesPersonnes(): void
    {
        $this->ouvrirSession('admin');

        $this->deposerParLEcran();
        $crawler = $this->client->request('GET', '/imports');

        self::assertSame('Atelier Fictif', trim($crawler->filter('[data-float-csv] [data-ligne="organisation"] dd')->text()));
        self::assertStringContainsString('3', $crawler->filter('[data-float-csv] [data-ligne="personnes"] dd')->text());
    }

    /** @return list<array{string, string, string, string|null}> */
    private function imports(): array
    {
        /** @var list<array{string, string, string, string|null}> $lignes */
        $lignes = $this->connexion()->fetchAllNumeric('SELECT s.code, i.type_objet, i.statut, i.empreinte FROM import i JOIN source s ON s.id = i.source_id ORDER BY i.type_objet');

        return $lignes;
    }

    private function deposerParLEcran(): void
    {
        $crawler = $this->client->request('GET', '/imports');
        $formulaire = $crawler->filter('[data-float-csv]')->selectButton('Importer l’export')->form();
        $champ = $formulaire->get('fichier');
        \assert($champ instanceof FileFormField);
        $champ->upload(self::EXPORT);
        $this->client->submit($formulaire);
        self::assertResponseStatusCodeSame(303);
    }

    private function deposerParLApi(string $type): void
    {
        $this->client->request('POST', '/api/v1/imports', ['source' => 'float-people', 'type' => $type], ['fichier' => new UploadedFile(self::EXPORT, 'export.csv', 'text/csv', null, true)], ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'multipart/form-data']);
    }

    private function ouvrirSession(string $code): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $code]);
        self::assertResponseStatusCodeSame(201);
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
