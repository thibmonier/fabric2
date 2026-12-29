<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-011 : GET .../points-hebdo/nouveau et POST/GET .../points-hebdo (CA-1, CA-2, CA-4, CA-5) sur PostgreSQL réel.
final class PointHebdoApiTest extends WebTestCase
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

    public function testLePremierPointNePrerempliQueLesChiffresImportes(): void
    {
        $projet = $this->projetDe98Jours();
        $this->base->ajouterResteAFaire($this->lotDe($projet), '12.5');
        $this->ouvrirSession('camille-cp');

        $this->lire('/api/v1/projets/' . $projet . '/points-hebdo/nouveau');

        self::assertResponseIsSuccessful();
        $nouveau = $this->corps();
        self::assertSame($this->lundiCourant(), $nouveau['semaine']);
        self::assertSame(['consomme' => '98.00', 'resteAFaire' => '12.50', 'atterrissage' => '110.50'], $nouveau['chiffres']);
        self::assertNull($nouveau['precedent'] ?? null);
        self::assertNull($nouveau['pointExistant'] ?? null);
        self::assertIsArray($nouveau['valeurs']);
        self::assertNull($nouveau['valeurs']['synthese']);
    }

    public function testLeNouveauPointReprendLaNoteDeLaSemainePrecedente(): void
    {
        $projet = $this->projetDe98Jours();
        $this->ouvrirSession('camille-cp');
        $this->insererPointDeLaSemaineDerniere($projet, 'Recette en cours');

        $this->lire('/api/v1/projets/' . $projet . '/points-hebdo/nouveau');

        self::assertResponseIsSuccessful();
        $nouveau = $this->corps();
        self::assertIsArray($nouveau['valeurs']);
        self::assertSame('Recette en cours', $nouveau['valeurs']['synthese']);
        self::assertIsArray($nouveau['precedent']);
        self::assertSame((new \DateTimeImmutable('monday last week', new \DateTimeZone('Europe/Paris')))->format('Y-m-d'), $nouveau['precedent']['semaine']);
    }

    public function testLEnregistrementCreeLePointAvecLesChiffresImportesEtLAuteur(): void
    {
        $projet = $this->projetDe98Jours();
        $this->ouvrirSession('camille-cp');

        $this->poster($projet, ['synthese' => 'Tout va bien']);

        self::assertResponseStatusCodeSame(201);
        $point = $this->corps();
        self::assertSame($this->lundiCourant(), $point['semaine']);
        self::assertSame('Tout va bien', $point['synthese']);
        self::assertSame('camille-cp', $point['saisiPar']);
        self::assertSame($projet, $point['projetId']);
        self::assertSame('98.00', \is_array($point['chiffres']) ? $point['chiffres']['consomme'] : null);
        self::assertSame(1, $this->nombrePoints());

        $this->lire('/api/v1/projets/' . $projet . '/points-hebdo');
        self::assertResponseIsSuccessful();
        self::assertSame([$point['id']], array_column($this->liste(), 'id'));
    }

    public function testUnSecondPointDeLaSemaineEstRefuseEn409EtLePointExistantEstPropose(): void
    {
        $projet = $this->projetDe98Jours();
        $this->ouvrirSession('camille-cp');
        $this->poster($projet, ['synthese' => 'Premier']);
        $premier = $this->corps();

        $this->poster($projet, ['synthese' => 'Second']);

        self::assertResponseStatusCodeSame(409);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertStringContainsString($this->texte($premier['id']), $this->texte($this->corps()['detail']));
        self::assertSame(1, $this->nombrePoints());

        $this->lire('/api/v1/projets/' . $projet . '/points-hebdo/nouveau');
        $existant = $this->corps()['pointExistant'];
        self::assertIsArray($existant);
        self::assertSame($premier['id'], $existant['id']);
    }

    public function testLaBaseRefuseDeuxPointsDuMemeProjetPourLaMemeSemaine(): void
    {
        $projet = $this->projetDe98Jours();
        $this->insererPoint($projet, '2026-12-28');

        $this->expectException(UniqueConstraintViolationException::class);
        $this->insererPoint($projet, '2026-12-28');
    }

    public function testUneSyntheseTropLongueRepond422SurLeChampSansRienEnregistrer(): void
    {
        $projet = $this->projetDe98Jours();
        $this->ouvrirSession('camille-cp');

        $this->poster($projet, ['synthese' => str_repeat('a', 2001)]);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertStringContainsString('synthese', $this->texte($this->corps()['detail']));
        self::assertSame(0, $this->nombrePoints());
    }

    public function testLeChefDeProjetEstRefuseSurUnProjetQuiNEstPasLeSien(): void
    {
        $projet = $this->projetDe98Jours('alex-cp');
        $this->ouvrirSession('camille-cp');

        $this->lire('/api/v1/projets/' . $projet . '/points-hebdo/nouveau');
        self::assertResponseStatusCodeSame(403);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');

        $this->poster($projet, ['synthese' => 'Intrus']);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->nombrePoints());
    }

    public function testLeDirecteurEtLAdministrateurNeSaisissentPas(): void
    {
        $projet = $this->projetDe98Jours();
        foreach (['dominique-dp', 'admin'] as $profil) {
            $this->ouvrirSession($profil);
            $this->poster($projet, ['synthese' => 'Non']);
            self::assertResponseStatusCodeSame(403);
        }
        self::assertSame(0, $this->nombrePoints());
    }

    public function testLeDirecteurLitLHistoriqueDesPoints(): void
    {
        $projet = $this->projetDe98Jours();
        $this->insererPointDeLaSemaineDerniere($projet, 'Note');
        $this->ouvrirSession('dominique-dp');

        $this->lire('/api/v1/projets/' . $projet . '/points-hebdo');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $this->liste());
    }

    public function testUnProjetInconnuRepond404EtSansSession401(): void
    {
        $projet = $this->projetDe98Jours();
        $this->lire('/api/v1/projets/' . $projet . '/points-hebdo/nouveau');
        self::assertResponseStatusCodeSame(401);

        $this->ouvrirSession('camille-cp');
        $this->lire('/api/v1/projets/018f0000-0000-7000-8000-000000000000/points-hebdo/nouveau');
        self::assertResponseStatusCodeSame(404);
        $this->poster('pas-un-uuid', ['synthese' => 'x']);
        self::assertResponseStatusCodeSame(404);
    }

    public function testUnCorpsQuiNEstPasDuJsonRepond422(): void
    {
        $projet = $this->projetDe98Jours();
        $this->ouvrirSession('camille-cp');

        $this->client->request('POST', '/api/v1/projets/' . $projet . '/points-hebdo', server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], content: '{pas du json');

        self::assertResponseStatusCodeSame(422);
    }

    /** @return list<array{axe: string, niveau: string, tendance: string}> */
    private static function cotationsVertes(): array
    {
        return array_map(static fn(string $axe): array => ['axe' => $axe, 'niveau' => 'vert', 'tendance' => 'stable'], ['delais', 'perimetre_qualite', 'budget', 'relation_client']);
    }

    private function projetDe98Jours(string $chef = 'camille-cp'): string
    {
        $projet = $this->base->creerProjet($chef, '94500', '135');
        $this->base->ajouterTemps($projet, $this->base->creerLot($projet, '135'), '2026-01-05', '98');

        return $projet;
    }

    private function lotDe(string $projet): string
    {
        return $this->texte($this->connexion->fetchOne('SELECT id FROM lot WHERE projet_id = :p', ['p' => $projet]));
    }

    private function lundiCourant(): string
    {
        return (new \DateTimeImmutable('monday this week', new \DateTimeZone('Europe/Paris')))->format('Y-m-d');
    }

    private function insererPointDeLaSemaineDerniere(string $projet, string $synthese): void
    {
        $this->insererPoint($projet, (new \DateTimeImmutable('monday last week', new \DateTimeZone('Europe/Paris')))->format('Y-m-d'), $synthese);
    }

    private function insererPoint(string $projet, string $semaine, ?string $synthese = null): void
    {
        $id = \Symfony\Component\Uid\Uuid::v7()->toRfc4122();
        $this->connexion->insert('point_hebdo', [
            'id' => $id,
            'projet_id' => $projet,
            'semaine' => $semaine,
            'synthese' => $synthese,
            'statut_global' => 'vert',
            'statut_affiche' => 'vert',
            'saisi_par' => 'camille-cp',
            'saisi_le' => '2026-12-21T09:00:00+01:00',
        ]);
        foreach (['delais', 'perimetre_qualite', 'budget', 'relation_client'] as $axe) {
            $this->connexion->insert('cotation', ['id' => \Symfony\Component\Uid\Uuid::v7()->toRfc4122(), 'point_hebdo_id' => $id, 'axe' => $axe, 'niveau' => 'vert', 'tendance' => 'stable']);
        }
    }

    private function texte(mixed $valeur): string
    {
        self::assertTrue(\is_string($valeur) || \is_int($valeur));

        return (string) $valeur;
    }

    private function nombrePoints(): int
    {
        return (int) $this->texte($this->connexion->fetchOne('SELECT COUNT(*) FROM point_hebdo'));
    }

    private function lire(string $chemin): void
    {
        $this->client->request('GET', $chemin, server: ['HTTP_ACCEPT' => 'application/json']);
    }

    /** @param array<string, mixed> $corps le corps complet (quatre axes verts, statut vert) complété par le test */
    private function poster(string $projet, array $corps): void
    {
        $corps += ['statutGlobal' => 'vert', 'cotations' => self::cotationsVertes()];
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
    private function liste(): array
    {
        $donnees = $this->corps();

        /** @var list<array<string, mixed>> $donnees */
        return $donnees;
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
