<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-024 : POST /api/v1/imports/float, même handler que la commande et le bouton ; droit IMPORTER (administrateur).
final class ImportFloatApiTest extends WebTestCase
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

    public function testSansSessionLApiRepond401(): void
    {
        $this->lancer();

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testUnChefDeProjetEstRefuse(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        $this->lancer();

        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->connexion()->fetchOne('SELECT COUNT(*) FROM import'));
    }

    public function testLAdministrateurLanceLImportEtLeSuitComme(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
        $this->lancer();

        self::assertResponseStatusCodeSame(202);
        $import = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($import);
        self::assertSame('API Float', $import['source']);
        self::assertSame('Affectations', $import['type']);
        self::assertSame('recu', $import['statut']);
    }

    public function testUnSecondLancementPendantUnImportEnCoursRepond409(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
        $this->lancer();
        $this->lancer();

        self::assertResponseStatusCodeSame(409);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    private function lancer(): void
    {
        $this->client->request('POST', '/api/v1/imports/float', server: ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'], content: '{}');
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
