<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-062 : GET /api/v1/projets/{id}/temps?decoupage=&du=&au= (CA-1 à CA-5) sur PostgreSQL réel : mêmes handler et voter que l'écran, RFC 9457.
/**
 * @phpstan-type Detail array{decoupage: string, du: string, au: string, semaines: list<array{debut: string, numero: int, total?: string, signalements: int}>, lignes: list<array{libelle: string, semaines: list<array{jours?: string, nonSaisis?: string}>, total?: string}>, vide: bool, totalGeneral?: string}
 */
final class TempsApiTest extends WebTestCase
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
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testLeDetailParPersonneADesLignesDesColonnesParSemaineEtLesTotaux(): void
    {
        [$projet] = $this->projetAvecTemps();
        $this->ouvrirSession('camille-cp');

        $detail = $this->detail($projet, 'personne');

        self::assertSame(['personne', self::lundi(-8), self::dimanche(-1)], [$detail['decoupage'], $detail['du'], $detail['au']]);
        self::assertCount(8, $detail['semaines']);
        self::assertCount(2, $detail['lignes']);
        self::assertSame('10.00', $detail['totalGeneral'] ?? null);
        $totaux = array_column($detail['lignes'], 'total');
        rsort($totaux);
        self::assertSame(['7.00', '3.00'], $totaux);
        self::assertSame('7.00', $detail['semaines'][7]['total'] ?? null, 'Total de la colonne de la dernière semaine complète.');
    }

    public function testLeTotalGeneralEstLeMemeParProfilParLotEtCeluiDeLaFicheProjet(): void
    {
        [$projet] = $this->projetAvecTemps();
        $this->ouvrirSession('camille-cp');
        $consomme = $this->connexion->fetchOne('SELECT SUM(jours)::numeric(8,2)::text FROM temps WHERE projet_id = :p', ['p' => $projet]);

        $totaux = array_map(fn(string $d): mixed => $this->detail($projet, $d)['totalGeneral'] ?? null, ['personne', 'profil', 'lot']);

        self::assertSame(['10.00', '10.00', '10.00'], $totaux);
        $this->client->jsonRequest('GET', '/api/v1/projets/' . $projet);
        self::assertSame('10.00', $this->corps()['consomme'] ?? null);
        self::assertSame('10.00', $consomme);
    }

    public function testUneSemainePasseeAffecteeFermeSansTempsPorteLeNonSaisi(): void
    {
        $projet = $this->base->creerProjet();
        $luc = $this->base->creerCollaborateur('dev_back');
        $this->base->ajouterAffectation($projet, $luc, self::lundi(-1), '3');
        $this->base->ajouterAffectation($projet, $luc, self::lundi(0), '5');
        $this->ouvrirSession('camille-cp');

        $detail = $this->detail($projet, 'personne');

        self::assertSame('3.00', $detail['lignes'][0]['semaines'][7]['nonSaisis'] ?? null);
        self::assertSame(1, $detail['semaines'][7]['signalements']);
        self::assertSame(0, $detail['semaines'][6]['signalements']);
        self::assertTrue($detail['vide']);
    }

    public function testSansTempsImporteLeDetailEstVideEtSansTotal(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $detail = $this->detail($projet, 'personne');

        self::assertTrue($detail['vide']);
        self::assertArrayNotHasKey('totalGeneral', $detail);
        self::assertSame([], $detail['lignes']);
    }

    public function testLaPeriodeSeChoisitEtLesTempsHorsPeriodeSontIgnores(): void
    {
        [$projet] = $this->projetAvecTemps();
        $this->ouvrirSession('camille-cp');

        $detail = $this->detail($projet, 'personne', '&du=' . self::lundi(-7) . '&au=' . self::dimanche(-7));

        self::assertCount(1, $detail['semaines']);
        self::assertSame('3.00', $detail['totalGeneral'] ?? null);
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function parametresInvalides(): iterable
    {
        yield 'découpage hors liste' => ['decoupage=projet', ['decoupage']];
        yield 'date absurde' => ['decoupage=lot&du=2026-02-31', ['du']];
        yield 'fin avant début' => ['decoupage=lot&du=2026-12-21&au=2026-12-01', ['au']];
        yield 'plus de 52 semaines' => ['decoupage=lot&du=2024-01-01&au=2026-12-27', ['au']];
    }

    /** @param list<string> $champs */
    #[DataProvider('parametresInvalides')]
    public function testUnParametreInvalideRepond422AvecLeChampNomme(string $requete, array $champs): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/temps?' . $requete, server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        foreach ($champs as $champ) {
            self::assertStringContainsString('« ' . $champ . ' »', \is_string($this->corps()['detail'] ?? null) ? $this->corps()['detail'] : '');
        }
    }

    public function testLeChefDUnAutreProjetEstRefuseLeDirecteurEtLAdministrateurLisent(): void
    {
        [$projet] = $this->projetAvecTemps('camille-cp');

        $this->ouvrirSession('alex-cp');
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/temps', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(404);
        $this->ouvrirSession('admin');
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/temps', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(200);
        $this->ouvrirSession('dominique-dp');
        self::assertSame('10.00', $this->detail($projet, 'personne')['totalGeneral'] ?? null);
    }

    public function testUnProjetInconnuRepond404EtSansSessionRepond401(): void
    {
        $this->client->request('GET', '/api/v1/projets/0194f1c2-0009-7000-8000-000000000009/temps', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(401);

        $this->ouvrirSession('camille-cp');
        $this->client->request('GET', '/api/v1/projets/0194f1c2-0009-7000-8000-000000000009/temps', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(404);
    }

    public function testAucunCoutNiMargeNEstExpose(): void
    {
        [$projet] = $this->projetAvecTemps();
        $this->base->definirCoutProfil('dev_back', '500');
        $this->ouvrirSession('dominique-dp');

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/temps', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertDoesNotMatchRegularExpression('/cout|marge|euro|montant|taux/i', (string) $this->client->getResponse()->getContent());
    }

    /** @return array{string, string} projet et lot : Julie 7 j (dernière semaine complète) et Paul 3 j (huit semaines avant) */
    private function projetAvecTemps(string $chef = 'camille-cp'): array
    {
        $projet = $this->base->creerProjet($chef);
        $lot = $this->base->creerLot($projet, '50', 'Lot A');
        $lotB = $this->base->creerLot($projet, '50', 'Lot B');
        $julie = $this->base->creerCollaborateur('dev_back');
        $paul = $this->base->creerCollaborateur('qa');
        $this->base->ajouterTempsDe($julie, $projet, $lot, self::lundi(-1), '4');
        $this->base->ajouterTempsDe($julie, $projet, $lotB, self::lundi(-1), '3');
        $this->base->ajouterTempsDe($paul, $projet, $lot, self::lundi(-7), '3');

        return [$projet, $lot];
    }

    /** @return Detail */
    private function detail(string $projet, string $decoupage, string $periode = ''): array
    {
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/temps?decoupage=' . $decoupage . $periode, server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();

        /** @var Detail */
        return $this->corps();
    }

    /** @return array<string, mixed> */
    private function corps(): array
    {
        $corps = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($corps);

        /** @var array<string, mixed> $corps */
        return $corps;
    }

    /** Le lundi de la semaine courante, plus `$decalage` semaines. */
    private static function lundi(int $decalage): string
    {
        return HorlogeFigee::relatif('monday this week')->modify(\sprintf('%+d weeks', $decalage))->format('Y-m-d');
    }

    private static function dimanche(int $decalage): string
    {
        return HorlogeFigee::relatif('monday this week')->modify(\sprintf('%+d weeks', $decalage))->modify('+6 days')->format('Y-m-d');
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
