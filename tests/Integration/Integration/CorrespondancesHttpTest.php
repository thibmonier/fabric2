<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Integration\Domain\Import;
use App\Integration\Domain\Source;
use App\Integration\Domain\TypeObjet;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// API et écran des correspondances : mêmes handlers, même droit IMPORTER (US-004 CA-2, CA-4, CA-5).
final class CorrespondancesHttpTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private string $collaborateur;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist(new Source(Uuid::v7()->toRfc4122(), 'csv_everwin', 'Export CSV Everwin'));
        $entityManager->flush();
        $this->collaborateur = Uuid::v7()->toRfc4122();
        $this->connexion()->insert('collaborateur', [
            'id' => $this->collaborateur,
            'source_id' => $this->connexion()->fetchOne('SELECT id FROM source'),
            'cle_source' => 'C1',
            'code' => 'C001',
            'nom_affiche' => 'Collaborateur 001',
            'facturable' => 1,
            'capacite_hebdo_jours' => '5',
        ]);
    }

    public function testSansSessionLApiRepond401EnProblemJson(): void
    {
        $this->client->request('GET', '/api/v1/correspondances', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testUnChefDeProjetEstRefuseEn403SurToutesLesOperations(): void
    {
        $this->ouvrirSession('camille-cp');
        $import = $this->unImport();

        $this->client->request('GET', '/api/v1/correspondances', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(403);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        $this->enregistrer($this->collaborateur);
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/api/v1/imports/' . $import . '/anomalies', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->compter('correspondance'));
    }

    public function testLAdministrateurEnregistreUneCorrespondanceEtLaRelit(): void
    {
        $this->ouvrirSession('admin');

        $this->enregistrer($this->collaborateur);

        self::assertResponseStatusCodeSame(200);
        $this->client->request('GET', '/api/v1/correspondances', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $liste = $this->liste();
        self::assertCount(1, $liste);
        self::assertSame('csv_everwin', $liste[0]['source']);
        self::assertSame('collaborateurs', $liste[0]['type']);
        self::assertSame('C999', $liste[0]['cleSource']);
        self::assertSame($this->collaborateur, $liste[0]['idInterne']);
        self::assertSame('admin', $liste[0]['creePar']);
        self::assertArrayHasKey('creeLe', $liste[0]);
    }

    public function testUneCibleInexistanteEstRefuseeEn422(): void
    {
        $this->ouvrirSession('admin');

        $this->enregistrer(Uuid::v7()->toRfc4122());

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertStringContainsString('Aucun objet', \json_encode($this->objet()['detail'], JSON_THROW_ON_ERROR));
        self::assertSame(0, $this->compter('correspondance'));
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function corpsInvalides(): iterable
    {
        yield 'source inconnue' => [['source' => 'inconnue', 'type' => 'collaborateurs', 'cleSource' => 'C9']];
        yield 'type inconnu' => [['source' => 'csv_everwin', 'type' => 'planetes', 'cleSource' => 'C9']];
        yield 'type non relié' => [['source' => 'csv_everwin', 'type' => 'temps', 'cleSource' => 'C9']];
        yield 'clé vide' => [['source' => 'csv_everwin', 'type' => 'collaborateurs', 'cleSource' => ' ']];
    }

    /** @param array<string, string> $corps */
    #[\PHPUnit\Framework\Attributes\DataProvider('corpsInvalides')]
    public function testUnCorpsInvalideEstRefuseEn422(array $corps): void
    {
        $this->ouvrirSession('admin');

        $this->client->jsonRequest('PUT', '/api/v1/correspondances', $corps + ['idInterne' => $this->collaborateur]);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testUnCorpsSansLesChampsAttendusEstRefuseEn422(): void
    {
        $this->ouvrirSession('admin');

        $this->client->jsonRequest('PUT', '/api/v1/correspondances', ['source' => 'csv_everwin']);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testLesAnomaliesDUnImportSontListeesAvecCeQuIlFautRelier(): void
    {
        $this->ouvrirSession('admin');
        $import = $this->unImport();
        $this->connexion()->insert('anomalie', [
            'id' => Uuid::v7()->toRfc4122(), 'import_id' => $import, 'ligne' => 3, 'type' => 'identifiant_inconnu',
            'message' => 'Colonne « collaborateur » : inconnue', 'resolue' => 0,
            'type_objet_reference' => 'collaborateurs', 'cle_reference' => 'C999',
        ], ['resolue' => \Doctrine\DBAL\ParameterType::BOOLEAN]);

        $this->client->request('GET', '/api/v1/imports/' . $import . '/anomalies', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseIsSuccessful();
        $anomalies = $this->liste();
        self::assertCount(1, $anomalies);
        self::assertSame(3, $anomalies[0]['ligne']);
        self::assertSame('identifiant_inconnu', $anomalies[0]['type']);
        self::assertSame('Identifiant inconnu', $anomalies[0]['libelleType']);
        self::assertFalse($anomalies[0]['resolue']);
        self::assertSame('collaborateurs', $anomalies[0]['typeObjetReference']);
        self::assertSame('C999', $anomalies[0]['cleReference']);
    }

    public function testLesAnomaliesDUnImportInconnuRepondent404(): void
    {
        $this->ouvrirSession('admin');

        $this->client->request('GET', '/api/v1/imports/' . Uuid::v7()->toRfc4122() . '/anomalies', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    private function enregistrer(string $idInterne): void
    {
        $this->client->jsonRequest('PUT', '/api/v1/correspondances', [
            'source' => 'csv_everwin', 'type' => 'collaborateurs', 'cleSource' => 'C999', 'idInterne' => $idInterne,
        ]);
    }

    private function unImport(): string
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $source = $entityManager->getRepository(Source::class)->findOneBy(['code' => 'csv_everwin']);
        self::assertInstanceOf(Source::class, $source);
        $import = Import::recevoir(Uuid::v7()->toRfc4122(), $source, TypeObjet::Temps, new \DateTimeImmutable());
        $entityManager->persist($import);
        $entityManager->flush();

        return $import->id;
    }

    private function ouvrirSession(string $code): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $code]);
        self::assertResponseStatusCodeSame(201);
    }

    /** @return list<array<string, mixed>> */
    private function liste(): array
    {
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);
        self::assertTrue(array_is_list($donnees));

        /** @var list<array<string, mixed>> $donnees */
        return $donnees;
    }

    /** @return array<string, mixed> */
    private function objet(): array
    {
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var array<string, mixed> $donnees */
        return $donnees;
    }

    private function compter(string $table): int
    {
        $nombre = $this->connexion()->fetchOne(\sprintf('SELECT COUNT(*) FROM %s', $table));

        return \is_int($nombre) ? $nombre : 0;
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
