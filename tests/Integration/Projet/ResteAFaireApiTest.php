<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-007 : POST et GET /api/v1/lots/{id}/restes-a-faire (CA-1, CA-2, CA-3, CA-4, CA-5) sur PostgreSQL réel.
final class ResteAFaireApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private Connection $connexion;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testLaSaisieEstHistoriseeAvecAuteurEtDateEtRecalculeLAtterrissage(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->ouvrirSession('camille-cp');

        $this->poster($lot, ['jours' => '12.5', 'commentaire' => 'Reprise du périmètre']);

        self::assertResponseStatusCodeSame(201);
        $saisie = $this->corps();
        self::assertSame('12.50', $saisie['jours']);
        self::assertSame('camille-cp', $saisie['saisiPar']);
        self::assertSame('Reprise du périmètre', $saisie['commentaire']);
        self::assertSame($lot, $saisie['lotId']);
        self::assertIsString($saisie['saisiLe']);
        self::assertEqualsWithDelta(time(), (new \DateTimeImmutable((string) $saisie['saisiLe']))->getTimestamp(), 30);
        $indicateurs = $this->lireIndicateurs($projet);
        self::assertSame('12.50', $indicateurs['resteAFaire']['jours']);
        self::assertSame('110.50', $indicateurs['atterrissage']['jours']);
    }

    public function testLHistoriqueListeLesTroisSaisiesLaPlusRecenteEnPremier(): void
    {
        [, $lot] = $this->projetDe98Jours();
        $this->ouvrirSession('camille-cp');
        foreach (['30', '20', '12.5'] as $jours) {
            $this->poster($lot, ['jours' => $jours]);
        }

        $this->client->request('GET', '/api/v1/lots/' . $lot . '/restes-a-faire', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseIsSuccessful();
        $saisies = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($saisies);
        self::assertSame(['12.50', '20.00', '30.00'], array_map(static fn(mixed $s): mixed => \is_array($s) ? $s['jours'] : null, $saisies));
        self::assertSame(3, (int) $this->connexion->fetchOne('SELECT COUNT(*) FROM reste_a_faire'));
    }

    /** @return iterable<string, array{mixed}> */
    public static function valeursInvalides(): iterable
    {
        yield 'négative' => ['-3'];
        yield 'non numérique' => ['beaucoup'];
        yield 'absente' => [null];
        yield 'nombre JSON négatif' => [-2.5];
    }

    #[DataProvider('valeursInvalides')]
    public function testUneValeurInvalideRepond422EnProblemeSurLeChampSansRienEnregistrer(mixed $jours): void
    {
        [, $lot] = $this->projetDe98Jours();
        $this->ouvrirSession('camille-cp');

        $this->poster($lot, ['jours' => $jours]);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        $probleme = $this->corps();
        self::assertStringContainsString('jours', (string) $probleme['detail']);
        self::assertArrayNotHasKey('trace', $probleme);
        self::assertSame(0, (int) $this->connexion->fetchOne('SELECT COUNT(*) FROM reste_a_faire'));
    }

    public function testLeChefDeProjetEstRefuseSurUnLotDUnProjetQuiNEstPasLeSien(): void
    {
        [, $lot] = $this->projetDe98Jours('alex-cp');
        $this->ouvrirSession('camille-cp');

        $this->poster($lot, ['jours' => '5']);
        self::assertResponseStatusCodeSame(403);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');

        $this->client->request('GET', '/api/v1/lots/' . $lot . '/restes-a-faire', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, (int) $this->connexion->fetchOne('SELECT COUNT(*) FROM reste_a_faire'));
    }

    public function testLeDirecteurLitLHistoriqueMaisNeSaisitPas(): void
    {
        [, $lot] = $this->projetDe98Jours();
        $this->base->ajouterResteAFaire($lot, '44.5');
        $this->ouvrirSession('dominique-dp');

        $this->client->request('GET', '/api/v1/lots/' . $lot . '/restes-a-faire', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();

        $this->poster($lot, ['jours' => '5']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testLAdministrateurEstRefuse(): void
    {
        [, $lot] = $this->projetDe98Jours();
        $this->ouvrirSession('admin');

        $this->poster($lot, ['jours' => '5']);

        self::assertResponseStatusCodeSame(403);
    }

    /** @return iterable<string, array{string}> */
    public static function lotsInconnus(): iterable
    {
        yield 'inconnu' => ['018f0000-0000-7000-8000-000000000000'];
        yield 'mal formé' => ['pas-un-uuid'];
    }

    #[DataProvider('lotsInconnus')]
    public function testUnLotInconnuRepond404EnProbleme(string $lot): void
    {
        $this->ouvrirSession('camille-cp');

        $this->poster($lot, ['jours' => '5']);

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testSansSessionLApiRepond401(): void
    {
        [, $lot] = $this->projetDe98Jours();

        $this->poster($lot, ['jours' => '5']);

        self::assertResponseStatusCodeSame(401);
        self::assertSame(0, (int) $this->connexion->fetchOne('SELECT COUNT(*) FROM reste_a_faire'));
    }

    public function testUnCorpsQuiNEstPasDuJsonRepond422(): void
    {
        [, $lot] = $this->projetDe98Jours();
        $this->ouvrirSession('camille-cp');

        $this->client->request('POST', '/api/v1/lots/' . $lot . '/restes-a-faire', server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], content: '{pas du json');

        self::assertResponseStatusCodeSame(422);
    }

    /** @return array{string, string} projet et lot */
    private function projetDe98Jours(string $chef = 'camille-cp'): array
    {
        $projet = $this->base->creerProjet($chef, '94500', '135');
        $lot = $this->base->creerLot($projet, '135');
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', '98');

        return [$projet, $lot];
    }

    /** @param array<string, mixed> $corps */
    private function poster(string $lot, array $corps): void
    {
        $this->client->jsonRequest('POST', '/api/v1/lots/' . $lot . '/restes-a-faire', $corps, ['HTTP_ACCEPT' => 'application/json']);
    }

    /** @return array<string, mixed> */
    private function corps(): array
    {
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var array<string, mixed> $donnees */
        return $donnees;
    }

    /** @return array{resteAFaire: array{jours: ?string}, atterrissage: array{jours: ?string}} */
    private function lireIndicateurs(string $projet): array
    {
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/indicateurs', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();

        /** @var array{resteAFaire: array{jours: ?string}, atterrissage: array{jours: ?string}} */
        return $this->corps();
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
