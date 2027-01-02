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
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-070 : POST /api/v1/projets/{projetId}/preparation-point (CA-1, CA-3, CA-5, CA-6), adaptateur simulé, PostgreSQL réel.
final class PreparationPointApiTest extends WebTestCase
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
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    protected function tearDown(): void
    {
        $_SERVER['IA_ACTIVE'] = '1';
    }

    public function testLeDirecteurObtientDesElementsDontChacunRenvoieASaNoteOuASonRisque(): void
    {
        $projet = $this->projetAvecSources();
        $this->ouvrirSession('dominique-dp');

        $this->preparer($projet);

        self::assertResponseStatusCodeSame(200);
        $corps = $this->corps();
        self::assertSame('proposition_a_valider', $corps['etat']);
        self::assertSame('Proposition de l\'IA, non validée', $corps['libelle']);
        self::assertTrue($corps['simulation']);
        self::assertSame(0, $corps['ecartes']);
        /** @var list<array{texte: string, source: array{type: string, id: string}}> $elements */
        $elements = $corps['elements'];
        self::assertCount(5, $elements);
        $sources = array_map(static fn(array $e): string => $e['source']['type'], $elements);
        self::assertSame(3, \count(array_keys($sources, 'note', true)));
        self::assertSame(2, \count(array_keys($sources, 'risque', true)));
        foreach ($elements as $element) {
            self::assertNotSame('', $element['texte']);
            self::assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $element['source']['id']);
        }
        self::assertSame(1, $this->compter('appel_ia'));
    }

    public function testLeNomDuProjetNePartJamais(): void
    {
        $projet = $this->projetAvecSources();
        $this->ouvrirSession('dominique-dp');

        $this->preparer($projet);

        $consigne = self::getContainer()->get(AssistantRedactionSimule::class)->derniereConsignePreparation;
        self::assertNotNull($consigne);
        self::assertStringNotContainsString('Atlas', $consigne->donnees);
    }

    public function testSansSourceLaPreparationEstVideSansAppel(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('dominique-dp');

        $this->preparer($projet);

        self::assertResponseStatusCodeSame(200);
        self::assertSame([], $this->corps()['elements']);
        self::assertSame(0, $this->compter('appel_ia'));
    }

    public function testLeChefDeProjetResponsableVoitLeProjetSansPouvoirPreparerRepond403SansAppel(): void
    {
        $projet = $this->projetAvecSources();
        $this->ouvrirSession('camille-cp');

        $this->preparer($projet);

        self::assertResponseStatusCodeSame(403);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertSame(0, $this->compter('appel_ia'));
    }

    public function testLAdministrateurVoitLeProjetSansPouvoirPreparerRepond403(): void
    {
        $projet = $this->projetAvecSources();
        $this->ouvrirSession('admin');

        $this->preparer($projet);

        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->compter('appel_ia'));
    }

    public function testSansSessionRepond401EtProjetInconnu404(): void
    {
        $projet = $this->projetAvecSources();
        $this->preparer($projet);
        self::assertResponseStatusCodeSame(401);

        $this->ouvrirSession('dominique-dp');
        $this->preparer('018f0000-0000-7000-8000-000000000000');
        self::assertResponseStatusCodeSame(404);
    }

    public function testFonctionCoupeeRepond503SansAppelNiJournal(): void
    {
        $projet = $this->projetAvecSources();
        $this->ouvrirSession('dominique-dp');
        $_SERVER['IA_ACTIVE'] = '0';

        $this->preparer($projet);

        self::assertResponseStatusCodeSame(503);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertSame(0, $this->compter('appel_ia'));
    }

    public function testLePlafondAtteintRepond429SansEnvoyerLAppel(): void
    {
        $projet = $this->projetAvecSources();
        $this->ouvrirSession('dominique-dp');
        for ($i = 0; $i < 20; ++$i) {
            $this->connexion->insert('appel_ia', ['id' => Uuid::v7()->toRfc4122(), 'profil' => 'dominique-dp', 'appele_le' => HorlogeFigee::instant()->format('c'), 'taille_entree' => 10, 'duree_ms' => 1, 'resultat' => 'ok']);
        }

        $this->preparer($projet);

        self::assertResponseStatusCodeSame(429);
        self::assertNull(self::getContainer()->get(AssistantRedactionSimule::class)->derniereConsignePreparation);
        self::assertSame(20, $this->compter('appel_ia'));
    }

    public function testUnCorpsQuiNEstPasDuJsonRepond415(): void
    {
        $projet = $this->projetAvecSources();
        $this->ouvrirSession('dominique-dp');

        $this->client->request('POST', '/api/v1/projets/' . $projet . '/preparation-point', server: ['CONTENT_TYPE' => 'text/plain', 'HTTP_ACCEPT' => 'application/json'], content: 'x');

        self::assertResponseStatusCodeSame(415);
        self::assertSame(0, $this->compter('appel_ia'));
    }

    /** Trois notes récentes et deux risques ouverts, pour un projet dont le nom ne doit jamais partir. */
    private function projetAvecSources(): string
    {
        $projet = $this->base->creerProjet();
        $this->connexion->update('projet', ['nom' => 'Atlas Refonte'], ['id' => $projet]);
        foreach (['decision' => 'Choisir le fournisseur d\'Atlas', 'action' => 'Relancer le client', 'note' => 'Point de cadrage'] as $type => $contenu) {
            $this->connexion->insert('note', ['id' => Uuid::v7()->toRfc4122(), 'projet_id' => $projet, 'type' => $type, 'contenu' => $contenu, 'auteur' => 'camille-cp', 'cree_le' => '2026-12-10T09:00:00+01:00']);
        }
        $this->base->ajouterRisque($projet, 'Retard de livraison', '2027-02-01');
        $this->base->ajouterRisque($projet, 'Départ d\'un expert', '2027-02-15', 'ouvert', 'elevee');

        return $projet;
    }

    private function preparer(string $projet): void
    {
        $this->client->jsonRequest('POST', '/api/v1/projets/' . $projet . '/preparation-point', [], ['HTTP_ACCEPT' => 'application/json']);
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
