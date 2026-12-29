<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-012 : cotations par axe et statut global justifié par POST .../points-hebdo (CA-1 à CA-5) sur PostgreSQL réel.
final class PointHebdoCotationsApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const array AXES = ['delais', 'perimetre_qualite', 'budget', 'relation_client'];

    private KernelBrowser $client;
    private BaseProjets $base;
    private Connection $connexion;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
    }

    public function testLesQuatreCotationsAvecTendanceSontEnregistreesAvecLePointEtRelues(): void
    {
        $projet = $this->projet();

        $this->poster($projet, 'orange', 'Périmètre à arbitrer', [
            ['axe' => 'delais', 'niveau' => 'vert', 'tendance' => 'baisse'],
            ['axe' => 'perimetre_qualite', 'niveau' => 'orange', 'tendance' => 'stable'],
            ['axe' => 'budget', 'niveau' => 'vert', 'tendance' => 'hausse'],
            ['axe' => 'relation_client', 'niveau' => 'vert', 'tendance' => 'stable'],
        ]);

        self::assertResponseStatusCodeSame(201);
        $point = $this->corps();
        self::assertSame('orange', $point['statutGlobal']);
        self::assertSame('orange', $point['statutAffiche']);
        self::assertSame('Périmètre à arbitrer', $point['justification']);
        self::assertSame(['delais', 'perimetre_qualite', 'budget', 'relation_client'], array_column($this->tableau($point['cotations']), 'axe'));
        self::assertSame('baisse', $this->tableau($point['cotations'])[0]['tendance']);
        self::assertSame(4, (int) $this->connexion->fetchOne('SELECT COUNT(*) FROM cotation')); // phpstan-ignore cast.int

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/points-hebdo', server: ['HTTP_ACCEPT' => 'application/json']);
        $relus = $this->tableau(json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR));
        self::assertSame($point['cotations'], $relus[0]['cotations']);
    }

    public function testTousLesAxesVertsEtStatutVertNeDemandentPasDeJustification(): void
    {
        $this->poster($this->projet(), 'vert', null, self::verts());

        self::assertResponseStatusCodeSame(201);
        self::assertArrayNotHasKey('justification', $this->corps());
    }

    public function testUnAxeRougeAvecUnStatutOrangeJustifieEstEnregistre(): void
    {
        $this->poster($this->projet(), 'orange', 'Plan d\'action validé', self::verts(['delais' => 'rouge']));

        self::assertResponseStatusCodeSame(201);
        self::assertSame('Plan d\'action validé', $this->corps()['justification']);
    }

    public function testUnStatutPlusFavorableQueLePireAxeSansJustificationRepond422SurLeChampSansRienEcrire(): void
    {
        $this->poster($this->projet(), 'orange', null, self::verts(['delais' => 'rouge']));

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertStringContainsString('justification', $this->texte($this->corps()['detail']));
        self::assertSame('0', (string) $this->connexion->fetchOne('SELECT COUNT(*) FROM point_hebdo')); // phpstan-ignore cast.string
        self::assertSame('0', (string) $this->connexion->fetchOne('SELECT COUNT(*) FROM cotation')); // phpstan-ignore cast.string
    }

    public function testLeSeuilCritiqueImposeLeRougeAfficheMemePourUnStatutVertJustifie(): void
    {
        $projet = $this->projet(consomme: '140');

        $this->poster($projet, 'vert', 'Budget en cours de révision', self::verts());

        self::assertResponseStatusCodeSame(201);
        self::assertSame(['vert', 'rouge'], [$this->corps()['statutGlobal'], $this->corps()['statutAffiche']]);

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/points-hebdo', server: ['HTTP_ACCEPT' => 'application/json']);
        $relus = $this->tableau(json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR));
        self::assertSame('rouge', $relus[0]['statutAffiche']);
    }

    public function testLeSeuilCritiqueSansJustificationRefuseLeStatutVert(): void
    {
        $this->poster($this->projet(consomme: '140'), 'vert', null, self::verts());

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('justification', $this->texte($this->corps()['detail']));
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function corpsInvalides(): iterable
    {
        yield 'statut global absent' => [['cotations' => self::verts()], 'statutGlobal'];
        yield 'statut global inconnu' => [['statutGlobal' => 'bleu', 'cotations' => self::verts()], 'statutGlobal'];
        yield 'cotations absentes' => [['statutGlobal' => 'vert'], 'cotations'];
        yield 'un axe manquant' => [['statutGlobal' => 'vert', 'cotations' => \array_slice(self::verts(), 0, 3)], 'cotations'];
        yield 'niveau inconnu' => [['statutGlobal' => 'vert', 'cotations' => self::verts(['budget' => 'violet'])], 'cotations.budget.niveau'];
        yield 'tendance inconnue' => [['statutGlobal' => 'vert', 'cotations' => [['axe' => 'budget', 'niveau' => 'vert', 'tendance' => 'x'], ...\array_slice(self::verts(), 0, 3)]], 'cotations.budget.tendance'];
        yield 'cotation mal formée' => [['statutGlobal' => 'vert', 'cotations' => ['budget']], 'cotations'];
    }

    /** @param array<string, mixed> $corps */
    #[DataProvider('corpsInvalides')]
    public function testUnCorpsInvalideRepond422SurLeChampSansRienEnregistrer(array $corps, string $champ): void
    {
        $projet = $this->projet();

        $this->client->jsonRequest('POST', '/api/v1/projets/' . $projet . '/points-hebdo', $corps, ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertStringContainsString('« ' . $champ . ' »', $this->texte($this->corps()['detail']));
        self::assertSame('0', (string) $this->connexion->fetchOne('SELECT COUNT(*) FROM point_hebdo')); // phpstan-ignore cast.string
    }

    public function testLeNouveauPointReprendLesCotationsEtLeStatutDeLaSemainePrecedente(): void
    {
        $projet = $this->projet();
        $this->insererPointPrecedent($projet);

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/points-hebdo/nouveau', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseIsSuccessful();
        $valeurs = $this->corps()['valeurs'];
        self::assertIsArray($valeurs);
        self::assertSame('orange', $valeurs['statutGlobal']);
        self::assertSame(['orange', 'baisse'], [$this->tableau($valeurs['cotations'])[1]['niveau'], $this->tableau($valeurs['cotations'])[1]['tendance']]);
        self::assertFalse($this->corps()['statutImpose'] ?? false);
    }

    public function testLeNouveauPointAnnonceLeRougeImposeQuandLeSeuilEstFranchi(): void
    {
        $projet = $this->projet(consomme: '140');

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/points-hebdo/nouveau', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertSame('rouge', $this->corps()['statutImpose']);
        $valeurs = $this->corps()['valeurs'];
        self::assertIsArray($valeurs);
        self::assertNull($valeurs['cotations'] ?? null);
    }

    public function testLaBaseRefuseDeuxCotationsDuMemeAxeSurUnPoint(): void
    {
        $projet = $this->projet();
        $point = $this->insererPointPrecedent($projet);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->connexion->insert('cotation', ['id' => Uuid::v7()->toRfc4122(), 'point_hebdo_id' => $point, 'axe' => 'delais', 'niveau' => 'vert', 'tendance' => 'stable']);
    }

    /**
     * @param array<string, string> $niveaux niveau par axe (vert par défaut)
     *
     * @return list<array{axe: string, niveau: string, tendance: string}>
     */
    private static function verts(array $niveaux = []): array
    {
        return array_map(static fn(string $axe): array => ['axe' => $axe, 'niveau' => $niveaux[$axe] ?? 'vert', 'tendance' => 'stable'], self::AXES);
    }

    private function projet(string $consomme = '98'): string
    {
        $projet = $this->base->creerProjet('camille-cp', '94500', '135');
        $this->base->ajouterTemps($projet, $this->base->creerLot($projet, '135'), '2026-01-05', $consomme);

        return $projet;
    }

    /** Un point de la semaine dernière : statut orange, quatre axes dont « périmètre et qualité » orange en baisse. */
    private function insererPointPrecedent(string $projet): string
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('point_hebdo', [
            'id' => $id,
            'projet_id' => $projet,
            'semaine' => (new \DateTimeImmutable('monday last week', new \DateTimeZone('Europe/Paris')))->format('Y-m-d'),
            'statut_global' => 'orange',
            'statut_affiche' => 'orange',
            'justification' => 'Reprise',
            'saisi_par' => 'camille-cp',
            'saisi_le' => '2026-12-21T09:00:00+01:00',
        ]);
        foreach (self::AXES as $axe) {
            $orange = 'perimetre_qualite' === $axe;
            $this->connexion->insert('cotation', ['id' => Uuid::v7()->toRfc4122(), 'point_hebdo_id' => $id, 'axe' => $axe, 'niveau' => $orange ? 'orange' : 'vert', 'tendance' => $orange ? 'baisse' : 'stable']);
        }

        return $id;
    }

    /** @param list<array<string, string>> $cotations */
    private function poster(string $projet, string $statut, ?string $justification, array $cotations): void
    {
        $corps = ['statutGlobal' => $statut, 'cotations' => $cotations];
        if (null !== $justification) {
            $corps['justification'] = $justification;
        }
        $this->client->jsonRequest('POST', '/api/v1/projets/' . $projet . '/points-hebdo', $corps, ['HTTP_ACCEPT' => 'application/json']);
    }

    /** @return array<string, mixed> */
    private function corps(): array
    {
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var array<string, mixed> $donnees */
        return $donnees;
    }

    /** @return list<array<string, mixed>> */
    private function tableau(mixed $valeur): array
    {
        self::assertIsArray($valeur);

        /** @var list<array<string, mixed>> $valeur */
        return $valeur;
    }

    private function texte(mixed $valeur): string
    {
        self::assertIsString($valeur);

        return $valeur;
    }
}
