<?php

declare(strict_types=1);

namespace App\Tests\Integration\Parite;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\TypeObjet;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-024, API-01 : l'écran Imports et GET /api/v1/imports/{id} disent la même chose de l'import Float (mêmes handlers, mêmes droits).
final class ImportFloatPariteTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const array LIBELLES_ECRAN = ['recu' => 'Reçu', 'valide' => 'Validé', 'applique' => 'Dernier import appliqué', 'rejete' => 'Dernier import rejeté'];

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
    }

    /** @return iterable<string, array{string}> */
    public static function statuts(): iterable
    {
        foreach (['recu', 'applique', 'rejete'] as $statut) {
            yield $statut => [$statut];
        }
    }

    #[DataProvider('statuts')]
    public function testLEcranEtLApiDonnentLeMemeStatutPourLaSourceFloat(string $statut): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
        $id = $this->poserUnImportFloat($statut);

        $this->client->request('GET', '/api/v1/imports/' . $id, server: ['HTTP_ACCEPT' => 'application/json']);
        /** @var array{source: string, statut: string, type: string} $api */
        $api = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        $crawler = $this->client->request('GET', '/imports');

        self::assertSame($statut, $api['statut']);
        self::assertSame('API Float', $api['source']);
        self::assertStringContainsString(self::LIBELLES_ECRAN[$statut], $crawler->filter('[data-source-float]')->text());
        self::assertStringContainsString($api['source'], $crawler->filter('.table-donnees tbody')->text());
    }

    public function testLEcranEtLApiRefusentLeLancementAuChefDeProjet(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);

        $this->client->request('POST', '/imports/float');
        $ecran = $this->client->getResponse()->getStatusCode();
        $this->client->request('POST', '/api/v1/imports/float', server: ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'], content: '{}');

        self::assertSame(403, $ecran);
        self::assertSame($ecran, $this->client->getResponse()->getStatusCode());
        self::assertSame(0, self::getContainer()->get(Connection::class)->fetchOne('SELECT COUNT(*) FROM import'));
    }

    private function poserUnImportFloat(string $statut): string
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $source = self::getContainer()->get(SourceRepository::class)->parCode('float_api') ?? throw new \LogicException('float_api');
        $import = Import::recevoir($imports->prochaineIdentite(), $source, TypeObjet::Affectations, new \DateTimeImmutable());
        if ('recu' !== $statut) {
            $import->valider();
            'applique' === $statut ? $import->appliquer(12, new \DateTimeImmutable()) : $import->rejeter();
        }
        $imports->enregistrer($import);

        return $import->id;
    }
}
