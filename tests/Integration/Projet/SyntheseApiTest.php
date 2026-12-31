<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Projet\Infrastructure\Ia\AssistantRedactionSimule;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-025 : POST /api/v1/projets/{projetId}/points-hebdo/synthese (CA-1, CA-3, CA-4, CA-5), adaptateur simulé, PostgreSQL réel.
final class SyntheseApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private Connection $connexion;

    protected function setUp(): void
    {
        $_SERVER['IA_ACTIVE'] = '1';
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    protected function tearDown(): void
    {
        $_SERVER['IA_ACTIVE'] = '1';
    }

    public function testLaPropositionEstMarqueeAValiderEtRienNEstEnregistreDansLePoint(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->demander($projet, ['notes' => 'Livraison du lot']);

        self::assertResponseStatusCodeSame(200);
        $proposition = $this->corps();
        self::assertSame('proposition_a_valider', $proposition['etat']);
        self::assertSame('Proposition, à valider', $proposition['libelle']);
        self::assertNotSame('', $proposition['texte']);
        self::assertSame(0, $this->compter('point_hebdo'));
        self::assertSame(1, $this->compter('appel_ia'));
    }

    public function testLeTexteEnvoyeContientLeCodeJamaisLeNomEtAucunChiffre(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterTemps($projet, null, '2026-12-01', '1');
        $this->ouvrirSession('camille-cp');

        $this->demander($projet, ['notes' => 'Collaborateur 1 manque 12 jours', 'justification' => 'Retard de 3 semaines']);

        self::assertResponseStatusCodeSame(200);
        $consigne = self::getContainer()->get(AssistantRedactionSimule::class)->derniereConsigne;
        self::assertNotNull($consigne);
        $envoye = $consigne->donnees;
        self::assertStringContainsString('COL1', $envoye);
        self::assertStringNotContainsString('Collaborateur', $envoye);
        self::assertSame(0, preg_match('/\d/', str_replace('COL1', '', $envoye)));
    }

    public function testFonctionCoupeeRepond503SansAppelNiJournal(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');
        $_SERVER['IA_ACTIVE'] = '0';

        $this->demander($projet, []);

        self::assertResponseStatusCodeSame(503);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertSame(0, $this->compter('appel_ia'));
    }

    public function testLePlafondAtteintRepond429SansEnvoyerLAppel(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');
        for ($i = 0; $i < 20; ++$i) {
            $this->connexion->insert('appel_ia', ['id' => \Symfony\Component\Uid\Uuid::v7()->toRfc4122(), 'profil' => 'camille-cp', 'appele_le' => (HorlogeFigee::instant())->format('c'), 'taille_entree' => 10, 'duree_ms' => 1, 'resultat' => 'ok']);
        }

        $this->demander($projet, []);

        self::assertResponseStatusCodeSame(429);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertNull(self::getContainer()->get(AssistantRedactionSimule::class)->derniereConsigne);
        self::assertSame(20, $this->compter('appel_ia'));
    }

    public function testLeDirecteurEtUnAutreChefDeProjetSontRefuses(): void
    {
        $projet = $this->base->creerProjet('alex-cp');

        $this->ouvrirSession('camille-cp');
        $this->demander($projet, []);
        self::assertResponseStatusCodeSame(403);

        $this->ouvrirSession('dominique-dp');
        $this->demander($projet, []);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->compter('appel_ia'));
    }

    public function testSansSessionRepond401EtProjetInconnu404(): void
    {
        $projet = $this->base->creerProjet();
        $this->demander($projet, []);
        self::assertResponseStatusCodeSame(401);

        $this->ouvrirSession('camille-cp');
        $this->demander('018f0000-0000-7000-8000-000000000000', []);
        self::assertResponseStatusCodeSame(404);
    }

    public function testUnPointInvalideRepond422SansAppel(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->demander($projet, ['statutGlobal' => 'violet']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->compter('appel_ia'));
    }

    // Sécurité 2 : justification et notes bornées à 2 000 caractères (comme l'OpenAPI), 422 RFC 9457, aucun appel ni ligne de journal.
    /** @return iterable<string, array{string}> */
    public static function champsLibres(): iterable
    {
        yield 'justification' => ['justification'];
        yield 'notes' => ['notes'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('champsLibres')]
    public function testUnTexteLibreDePlusDeDeuxMilleCaracteresRepond422SansAppel(string $champ): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->demander($projet, [$champ => str_repeat('a', 2001)]);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        $detail = $this->corps()['detail'] ?? '';
        self::assertIsString($detail);
        self::assertStringContainsString('« ' . $champ . ' »', $detail);
        self::assertSame(0, $this->compter('appel_ia'));
        self::assertNull(self::getContainer()->get(AssistantRedactionSimule::class)->derniereConsigne);
    }

    /** @param array<string, mixed> $corps complété : statut vert, quatre axes verts */
    private function demander(string $projet, array $corps): void
    {
        $axes = array_map(static fn(string $axe): array => ['axe' => $axe, 'niveau' => 'vert', 'tendance' => 'stable'], ['delais', 'perimetre_qualite', 'budget', 'relation_client']);
        $this->client->jsonRequest('POST', '/api/v1/projets/' . $projet . '/points-hebdo/synthese', $corps + ['statutGlobal' => 'vert', 'cotations' => $axes], ['HTTP_ACCEPT' => 'application/json']);
    }

    private function compter(string $table): int
    {
        $n = $this->connexion->fetchOne('SELECT COUNT(*) FROM ' . $table);
        self::assertTrue(\is_int($n) || \is_string($n));

        return (int) $n;
    }

    /** @return array<string, mixed> */
    private function corps(): array
    {
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var array<string, mixed> $donnees */
        return $donnees;
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
