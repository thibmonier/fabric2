<?php

declare(strict_types=1);

namespace App\Tests\Integration\Parite;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceAdapter;
use App\Tests\Support\Projet\JeuFictif;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// API-01, premier test de parité : l'écran et l'API renvoient la même liste (mêmes projets, même ordre, même consommé, même dérive : US-031).
final class ListeProjetsPariteTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $conteneur = self::getContainer();
        (new JeuFictif(
            $conteneur->get(EntityManagerInterface::class),
            $conteneur->get(ImportRepository::class),
            $conteneur->get(SourceAdapter::class),
            $conteneur->get(EcritureDonnees::class),
        ))->charger();
    }

    #[DataProvider('profils')]
    public function testLEcranEtLApiRenvoientLaMemeListe(string $profil, int $attendus): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);

        $this->client->request('GET', '/projets');
        $ecran = $this->client->getCrawler()->filter('tbody tr')->each(static fn($ligne): array => [
            'id' => $ligne->attr('data-projet'),
            'nom' => $ligne->filter('th a')->text(),
            'consomme' => $ligne->filter('[data-consomme]')->text(),
            'derive' => $ligne->filter('[data-derive]')->attr('data-statut'),
        ]);
        $this->client->request('GET', '/api/v1/projets', server: ['HTTP_ACCEPT' => 'application/json']);
        $api = array_map(static fn(array $projet): array => [
            'id' => $projet['id'],
            'nom' => $projet['nom'],
            'consomme' => \App\Projet\Presentation\Web\JoursExtension::afficher(is_numeric($projet['consomme']) ? $projet['consomme'] : '0') . ' j',
            'derive' => self::statutDerive($projet),
        ], $this->projetsApi());

        self::assertCount($attendus, $ecran);
        self::assertSame($ecran, $api);
    }

    /** @param array<string, mixed> $projet */
    private static function statutDerive(array $projet): string
    {
        self::assertIsArray($projet['indicateurs']);
        self::assertIsArray($projet['indicateurs']['derive']);

        return null === $projet['indicateurs']['derive']['pourcentage'] ? 'non_calculable' : 'calcule';
    }

    /** @return iterable<string, array{string, int}> */
    public static function profils(): iterable
    {
        yield 'chef de projet' => ['camille-cp', 3];
        yield 'directeur' => ['dominique-dp', 12];
    }

    /** @return list<array<string, mixed>> */
    private function projetsApi(): array
    {
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var list<array<string, mixed>> $donnees */
        return $donnees;
    }
}
