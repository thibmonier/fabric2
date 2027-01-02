<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Statistiques\Application\IndicateursProjetHandler;
use App\Statistiques\Application\RecalculerFaitsHandler;
use App\Statistiques\Infrastructure\Doctrine\DbalContratProjets;
use App\Statistiques\Infrastructure\Doctrine\DbalCoutsConsommes;
use App\Statistiques\Infrastructure\Doctrine\DbalFaitsProjetRepository;
use App\Statistiques\Infrastructure\Doctrine\DbalSourceFaits;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Statistiques\MasquageEnMemoire;
use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Logging\Middleware;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\AbstractLogger;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-006 : GET /api/v1/projets/{id}/indicateurs (CA-1 à CA-5 et droits ProjetVoter).
/**
 * @phpstan-type Calcul array{jours: ?string, formule: string, termes: array<string, ?string>}
 * @phpstan-type Indicateurs array{
 *     id: string,
 *     periode: array{au: string},
 *     vendu: array{jours: string, euros: ?string},
 *     consomme: array{jours: string},
 *     resteAFaire: array{jours: ?string, saisi: bool},
 *     atterrissage: Calcul,
 *     derive: array{jours: ?string, pourcentage: ?string, formule: string, termes: array<string, ?string>},
 *     avancement: array{pourcentage: ?string, formule: string, termes: array<string, ?string>}
 * }
 */
final class IndicateursApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
    }

    public function testLAtterrissageEstLeConsommePlusLeResteAFaire(): void
    {
        $projet = $this->projetDe98JoursEt44Virgule5();
        $this->ouvrirSession('camille-cp');

        $indicateurs = $this->indicateurs($projet);

        self::assertSame('98.00', $indicateurs['consomme']['jours']);
        self::assertSame('44.50', $indicateurs['resteAFaire']['jours']);
        self::assertSame('142.50', $indicateurs['atterrissage']['jours']);
        self::assertSame($projet, $indicateurs['id']);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $indicateurs['periode']['au']);
    }

    public function testLaDeriveEstLAtterrissageMoinsLeBudgetRevise(): void
    {
        $projet = $this->projetDe98JoursEt44Virgule5();
        $this->ouvrirSession('camille-cp');

        $indicateurs = $this->indicateurs($projet);

        self::assertSame('7.50', $indicateurs['derive']['jours']);
        self::assertSame('5.56', $indicateurs['derive']['pourcentage']);
        self::assertSame('135.00', $indicateurs['vendu']['jours']);
        self::assertSame('94500.00', $indicateurs['vendu']['euros']);
    }

    public function testLaFormuleEtSesTermesSontExposes(): void
    {
        $projet = $this->projetDe98JoursEt44Virgule5();
        $this->ouvrirSession('camille-cp');

        $indicateurs = $this->indicateurs($projet);

        self::assertSame('consomme + reste_a_faire', $indicateurs['atterrissage']['formule']);
        self::assertSame(['consomme' => '98.00', 'reste_a_faire' => '44.50'], $indicateurs['atterrissage']['termes']);
        self::assertSame('atterrissage - budget_revise', $indicateurs['derive']['formule']);
        self::assertSame(['atterrissage' => '142.50', 'budget_revise' => '135.00'], $indicateurs['derive']['termes']);
        self::assertSame('consomme / atterrissage', $indicateurs['avancement']['formule']);
        self::assertSame('68.77', $indicateurs['avancement']['pourcentage']);
    }

    public function testUnLotSansResteAFaireLaisseLAtterrissageNonCalcule(): void
    {
        $projet = $this->base->creerProjet(budgetJoursRevise: '135');
        $lot = $this->base->creerLot($projet, '135');
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', '98');
        $this->ouvrirSession('camille-cp');

        $indicateurs = $this->indicateurs($projet);

        self::assertNull($indicateurs['resteAFaire']['jours']);
        self::assertFalse($indicateurs['resteAFaire']['saisi']);
        self::assertNull($indicateurs['atterrissage']['jours']);
        self::assertNull($indicateurs['derive']['jours']);
        self::assertNull($indicateurs['derive']['pourcentage']);
        self::assertNull($indicateurs['avancement']['pourcentage']);
        self::assertSame('98.00', $indicateurs['consomme']['jours']);
    }

    public function testUnProjetSansTempsAUnConsommeNulSansErreur(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $indicateurs = $this->indicateurs($projet);

        self::assertSame('0.00', $indicateurs['consomme']['jours']);
        self::assertNull($indicateurs['avancement']['pourcentage']);
        self::assertNull($indicateurs['vendu']['euros']);
    }

    public function testLeChefDeProjetEstRefuseSurLeProjetDUnAutreEnProblemeRfc9457(): void
    {
        $autre = $this->base->creerProjet('alex-cp');
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/api/v1/projets/' . $autre . '/indicateurs', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertStringNotContainsString('98.00', (string) $this->client->getResponse()->getContent());
    }

    public function testLeDirecteurVoitLesIndicateursDeTousLesProjets(): void
    {
        $projet = $this->base->creerProjet('alex-cp');
        $this->ouvrirSession('dominique-dp');

        self::assertSame('0.00', $this->indicateurs($projet)['consomme']['jours']);
    }

    public function testLAdministrateurLitLesIndicateurs(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('admin');

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/indicateurs', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(200);
    }

    /** @return iterable<string, array{string}> */
    public static function identifiantsInconnus(): iterable
    {
        yield 'inconnu' => ['018f0000-0000-7000-8000-000000000000'];
        yield 'mal formé' => ['pas-un-uuid'];
    }

    #[DataProvider('identifiantsInconnus')]
    public function testUnProjetInconnuRepond404EnProbleme(string $id): void
    {
        $this->ouvrirSession('dominique-dp');

        $this->client->request('GET', '/api/v1/projets/' . $id . '/indicateurs', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testSansSessionLApiRepond401(): void
    {
        $this->client->request('GET', '/api/v1/projets/' . $this->base->creerProjet() . '/indicateurs', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    // Le profileur n'est pas disponible en test : une connexion jumelle compte les requêtes SQL du cas d'usage (≤ 15 par page).
    public function testLesIndicateursCoutentMoinsDe15Requetes(): void
    {
        $projet = $this->projetDe98JoursEt44Virgule5();
        $compteur = new class extends AbstractLogger {
            public int $requetes = 0;

            public function log(mixed $level, string|\Stringable $message, array $context = []): void
            {
                if (str_starts_with((string) $message, 'Executing')) {
                    ++$this->requetes;
                }
            }
        };
        /** @var array{driver: 'pdo_pgsql', host: string, port: int, user: string, password: string, dbname: string} $parametres */
        $parametres = ['driver' => 'pdo_pgsql'] + self::getContainer()->get(Connection::class)->getParams();
        $connexion = DriverManager::getConnection($parametres, (new Configuration())->setMiddlewares([new Middleware($compteur)]));
        $handler = new IndicateursProjetHandler(new RecalculerFaitsHandler(new DbalSourceFaits($connexion), new DbalFaitsProjetRepository($connexion)), new DbalContratProjets($connexion), new DbalCoutsConsommes($connexion), new MasquageEnMemoire(Role::Directeur), new HorlogeFixe(), '5.00');

        $handler($projet);

        self::assertLessThanOrEqual(15, $compteur->requetes);
    }

    private function projetDe98JoursEt44Virgule5(): string
    {
        $projet = $this->base->creerProjet(montantContrat: '94500', budgetJoursRevise: '135');
        $lot = $this->base->creerLot($projet, '135');
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', '98');
        $this->base->ajouterResteAFaire($lot, '44.5');

        return $projet;
    }

    /** @return Indicateurs */
    private function indicateurs(string $projet): array
    {
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/indicateurs', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var Indicateurs $donnees */
        return $donnees;
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
