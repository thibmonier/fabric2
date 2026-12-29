<?php

declare(strict_types=1);

namespace App\Tests\Integration\Acces;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-021 CA-3 et CA-4 : PUT /api/v1/moi/preferences et thème exposé par GET /api/v1/moi.
final class PreferencesApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
    }

    public function testMoiExposeLeThemeClairParDefaut(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/api/v1/moi', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseIsSuccessful();
        self::assertSame('clair', $this->json()['theme']);
    }

    public function testChoisirLeThemeSombreLeConserveEtLExposeSurMoi(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->client->jsonRequest('PUT', '/api/v1/moi/preferences', ['theme' => 'sombre'], ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(200);
        self::assertSame('sombre', $this->json()['theme']);
        $this->client->request('GET', '/api/v1/moi', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertSame('sombre', $this->json()['theme']);
    }

    // US-022 CA-2 côté API : le choix des graphiques sombres est conservé et exposé, indépendamment du thème.
    public function testMoiExposeLesGraphiquesClairsParDefaut(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/api/v1/moi', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertSame('clair', $this->json()['theme_graphiques']);
    }

    public function testChoisirLesGraphiquesSombresLesConserveEtLesExposeSansChangerLeTheme(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->client->jsonRequest('PUT', '/api/v1/moi/preferences', ['theme_graphiques' => 'sombre'], ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(200);
        self::assertSame('sombre', $this->json()['theme_graphiques']);
        $this->client->request('GET', '/api/v1/moi', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertSame('sombre', $this->json()['theme_graphiques']);
        self::assertSame('clair', $this->json()['theme']);
    }

    public function testLesDeuxChoixPeuventEtreEnvoyesEnsemble(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->client->jsonRequest('PUT', '/api/v1/moi/preferences', ['theme' => 'sombre', 'theme_graphiques' => 'sombre'], ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(200);
        self::assertSame(['theme' => 'sombre', 'theme_graphiques' => 'sombre'], $this->json());
    }

    public function testUnGraphiqueInvalideNeChangeRienMemeSiLeThemeEstValide(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->client->jsonRequest('PUT', '/api/v1/moi/preferences', ['theme' => 'sombre', 'theme_graphiques' => 'violet'], ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        $this->client->request('GET', '/api/v1/moi', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertSame('clair', $this->json()['theme']);
        self::assertSame('clair', $this->json()['theme_graphiques']);
    }

    public function testLeChoixSuitLaPersonneEtNonLaSession(): void
    {
        $this->ouvrirSession('camille-cp');
        $this->client->jsonRequest('PUT', '/api/v1/moi/preferences', ['theme' => 'sombre'], ['HTTP_ACCEPT' => 'application/json']);
        $this->client->request('DELETE', '/api/v1/session');

        $this->ouvrirSession('dominique-dp');
        $this->client->request('GET', '/api/v1/moi', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertSame('clair', $this->json()['theme']);

        $this->client->request('DELETE', '/api/v1/session');
        $this->ouvrirSession('camille-cp');
        $this->client->request('GET', '/api/v1/moi', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertSame('sombre', $this->json()['theme']);
    }

    /** @param array<string, mixed> $corps */
    #[DataProvider('corpsInvalides')]
    public function testUneValeurInvalideDonne422EnProblemeRfc9457(array $corps): void
    {
        $this->ouvrirSession('camille-cp');

        $this->client->jsonRequest('PUT', '/api/v1/moi/preferences', $corps, ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        self::assertStringNotContainsString('vendor/', (string) $this->client->getResponse()->getContent());
        $this->client->request('GET', '/api/v1/moi', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertSame('clair', $this->json()['theme']);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function corpsInvalides(): iterable
    {
        yield 'violet' => [['theme' => 'violet']];
        yield 'absent' => [[]];
        yield 'pas un texte' => [['theme' => 3]];
        yield 'graphiques violet' => [['theme_graphiques' => 'violet']];
        yield 'graphiques pas un texte' => [['theme_graphiques' => 3]];
    }

    public function testSansSessionLaReponseEst401(): void
    {
        $this->client->jsonRequest('PUT', '/api/v1/moi/preferences', ['theme' => 'sombre'], ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }

    /** @return array<string, mixed> */
    private function json(): array
    {
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var array<string, mixed> $donnees */
        return $donnees;
    }
}
