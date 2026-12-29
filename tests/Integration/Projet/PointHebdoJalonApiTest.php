<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-013 : confiance dans le prochain jalon et dérive de date par POST .../points-hebdo (CA-1 à CA-5) sur PostgreSQL réel.
final class PointHebdoJalonApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private Connection $connexion;
    private string $jalon15;
    private string $jalon22;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
        $lundi = new \DateTimeImmutable('monday this week', new \DateTimeZone('Europe/Paris'));
        $this->jalon15 = $lundi->modify('+21 days')->format('Y-m-d');
        $this->jalon22 = $lundi->modify('+28 days')->format('Y-m-d');
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
    }

    public function testLeJalonPasseDuQuinzeAuVingtDeuxDeriveDe7JoursDepuisLaSemainePrecedente(): void
    {
        [$projet, $jalon] = $this->projetAvecJalon();
        $this->insererPointPrecedent($projet, $jalon, $this->jalon15, 4);

        $this->poster($projet, ['confianceJalon' => 3, 'dateJalon' => $this->jalon22]);

        self::assertResponseStatusCodeSame(201);
        $suivi = $this->corps()['jalon'];
        self::assertIsArray($suivi);
        self::assertSame([$jalon, $this->jalon22, 3, 7], [$suivi['id'], $suivi['date'], $suivi['confiance'], $suivi['deriveJours']]);
        self::assertSame([$this->jalon22, $this->jalon15], $this->connexion->fetchNumeric('SELECT date_prevue, date_precedente FROM jalon WHERE id = :id', ['id' => $jalon]));

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/points-hebdo', server: ['HTTP_ACCEPT' => 'application/json']);
        $relus = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($relus);
        self::assertIsArray($relus[0]);
        self::assertSame($suivi, $relus[0]['jalon']);
    }

    public function testUneDateInchangeeDerive0Jour(): void
    {
        [$projet, $jalon] = $this->projetAvecJalon();
        $this->insererPointPrecedent($projet, $jalon, $this->jalon15, 4);

        $this->poster($projet, ['confianceJalon' => 4]);

        self::assertResponseStatusCodeSame(201);
        $suivi = $this->corps()['jalon'];
        self::assertIsArray($suivi);
        self::assertSame(0, $suivi['deriveJours']);
    }

    public function testLaConfianceDeLaSemainePrecedenteEstPreremplie(): void
    {
        [$projet, $jalon] = $this->projetAvecJalon();
        $this->insererPointPrecedent($projet, $jalon, $this->jalon15, 3);

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/points-hebdo/nouveau', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseIsSuccessful();
        $nouveau = $this->corps();
        self::assertIsArray($nouveau['valeurs']);
        self::assertSame(3, $nouveau['valeurs']['confianceJalon']);
        self::assertTrue($nouveau['confianceActive']);
        self::assertIsArray($nouveau['jalon']);
        self::assertSame([$jalon, $this->jalon15], [$nouveau['jalon']['id'], $nouveau['jalon']['datePrevue']]);
    }

    /** @return iterable<string, array{mixed}> */
    public static function confiancesInvalides(): iterable
    {
        yield 'zéro' => [0];
        yield 'six' => [6];
        yield 'texte' => ['haute'];
        yield 'absente' => [null];
    }

    #[DataProvider('confiancesInvalides')]
    public function testUneConfianceInvalideRepond422SurLeChampSansRienEnregistrer(mixed $confiance): void
    {
        [$projet] = $this->projetAvecJalon();

        $this->poster($projet, ['confianceJalon' => $confiance]);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertStringContainsString('« confianceJalon »', $this->texte($this->corps()['detail']));
        self::assertSame(0, $this->compterPoints());
    }

    public function testLaBaseRefuseUneConfianceHorsDe1A5(): void
    {
        [$projet, $jalon] = $this->projetAvecJalon();

        $this->expectException(DriverException::class);
        $this->expectExceptionMessage('point_hebdo_confiance_chk');
        $this->insererPointPrecedent($projet, $jalon, $this->jalon15, 6);
    }

    public function testUnProjetSansJalonDesactiveLaConfianceAvecSonExplication(): void
    {
        $projet = $this->base->creerProjet('camille-cp', '94500', '135');

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/points-hebdo/nouveau', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseIsSuccessful();
        $nouveau = $this->corps();
        self::assertFalse($nouveau['confianceActive']);
        self::assertSame('aucun jalon à venir', $nouveau['confianceMotif']);
        self::assertArrayNotHasKey('jalon', $nouveau);

        $this->poster($projet, []);
        self::assertResponseStatusCodeSame(201);
        self::assertArrayNotHasKey('jalon', $this->corps());
    }

    public function testUneConfianceSansJalonRepond422(): void
    {
        $projet = $this->base->creerProjet('camille-cp', '94500', '135');

        $this->poster($projet, ['confianceJalon' => 3]);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('aucun jalon à venir', $this->texte($this->corps()['detail']));
    }

    /** @return array{string, string} projet et jalon */
    private function projetAvecJalon(): array
    {
        $projet = $this->base->creerProjet('camille-cp', '94500', '135');
        $this->base->ajouterTemps($projet, $this->base->creerLot($projet, '135'), '2026-01-05', '98');

        return [$projet, $this->base->creerJalon($projet, $this->jalon15)];
    }

    private function insererPointPrecedent(string $projet, string $jalon, string $dateJalon, int $confiance): void
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('point_hebdo', [
            'id' => $id,
            'projet_id' => $projet,
            'semaine' => (new \DateTimeImmutable('monday last week', new \DateTimeZone('Europe/Paris')))->format('Y-m-d'),
            'statut_global' => 'vert',
            'statut_affiche' => 'vert',
            'jalon_id' => $jalon,
            'jalon_date' => $dateJalon,
            'confiance_jalon' => $confiance,
            'derive_jalon_jours' => 0,
            'saisi_par' => 'camille-cp',
            'saisi_le' => '2026-12-21T09:00:00+01:00',
        ]);
        foreach (['delais', 'perimetre_qualite', 'budget', 'relation_client'] as $axe) {
            $this->connexion->insert('cotation', ['id' => Uuid::v7()->toRfc4122(), 'point_hebdo_id' => $id, 'axe' => $axe, 'niveau' => 'vert', 'tendance' => 'stable']);
        }
    }

    /** @param array<string, mixed> $corps */
    private function poster(string $projet, array $corps): void
    {
        $corps += ['statutGlobal' => 'vert', 'cotations' => array_map(static fn(string $axe): array => ['axe' => $axe, 'niveau' => 'vert', 'tendance' => 'stable'], ['delais', 'perimetre_qualite', 'budget', 'relation_client'])];
        $this->client->jsonRequest('POST', '/api/v1/projets/' . $projet . '/points-hebdo', $corps, ['HTTP_ACCEPT' => 'application/json']);
    }

    private function compterPoints(): int
    {
        $total = $this->connexion->fetchOne('SELECT COUNT(*) FROM point_hebdo');
        self::assertTrue(\is_int($total) || \is_string($total));

        return (int) $total;
    }

    /** @return array<string, mixed> */
    private function corps(): array
    {
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var array<string, mixed> $donnees */
        return $donnees;
    }

    private function texte(mixed $valeur): string
    {
        self::assertIsString($valeur);

        return $valeur;
    }
}
