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
use Symfony\Component\DomCrawler\Field\ChoiceFormField;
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

    public function testUnChefDeProjetEstRefuseEn403SurLEcranDesCorrespondances(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/correspondances');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('POST', '/correspondances', ['source' => 'csv_everwin', 'type' => 'collaborateurs', 'cle_source' => 'C999', 'id_interne' => $this->collaborateur]);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->compter('correspondance'));
    }

    public function testLEcranPresenteLeFormulaireDeSaisieAccessible(): void
    {
        $this->ouvrirSession('admin');

        $this->client->request('GET', '/correspondances');

        self::assertResponseIsSuccessful();
        foreach (['champ-source', 'champ-type', 'champ-cle', 'champ-interne'] as $champ) {
            self::assertSelectorExists(\sprintf('label[for=%1$s]', $champ));
            self::assertSelectorExists(\sprintf('#%1$s[required]', $champ));
        }
        self::assertSelectorExists('#champ-interne option[value="' . $this->collaborateur . '"]');
        self::assertSelectorTextContains('nav', 'Correspondances');
    }

    public function testLEcranEnregistreUneCorrespondanceEtLaListe(): void
    {
        $this->ouvrirSession('admin');
        $this->client->request('GET', '/correspondances');
        $formulaire = $this->client->getCrawler()->selectButton('Enregistrer')->form([
            'source' => 'csv_everwin', 'type' => 'collaborateurs', 'cle_source' => 'C999', 'id_interne' => $this->collaborateur,
        ]);

        $this->client->submit($formulaire);

        self::assertResponseStatusCodeSame(303);
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-correspondance]', 'C999');
        self::assertSelectorTextContains('[data-correspondance]', 'Collaborateur 001');
        self::assertSelectorTextContains('[data-correspondance]', 'admin');
    }

    public function testLEcranRefuseUneCibleInexistanteAvecUnMessageClair(): void
    {
        $this->ouvrirSession('admin');
        $this->client->request('GET', '/correspondances');
        $formulaire = $this->client->getCrawler()->selectButton('Enregistrer')->form(['source' => 'csv_everwin', 'type' => 'collaborateurs', 'cle_source' => 'C999']);
        $champ = $formulaire->get('id_interne');
        \assert($champ instanceof ChoiceFormField);
        $champ->disableValidation();
        $champ->setValue(Uuid::v7()->toRfc4122());

        $this->client->submit($formulaire);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role=alert]', 'Aucun objet');
        self::assertSame(0, $this->compter('correspondance'));
    }

    public function testLEcranRefuseUnJetonCsrfInvalide(): void
    {
        $this->ouvrirSession('admin');

        $this->client->request('POST', '/correspondances', ['source' => 'csv_everwin', 'type' => 'collaborateurs', 'cle_source' => 'C999', 'id_interne' => $this->collaborateur, '_csrf_token' => 'faux']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role=alert]', 'expiré');
        self::assertSame(0, $this->compter('correspondance'));
    }

    public function testLesAnomaliesDuSuiviProposentDeRelierLaCleInconnue(): void
    {
        $this->ouvrirSession('admin');
        $import = $this->unImport();
        $this->uneAnomalieInconnue($import, 3, 'C999');
        $this->uneAnomalieInconnue($import, 5, 'C888', true);

        $this->client->request('GET', '/imports/' . $import);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#titre-anomalies', '(1)');
        $lignes = $this->client->getCrawler()->filter('[data-anomalie]');
        self::assertCount(2, $lignes);
        self::assertStringContainsString('Identifiant inconnu', $lignes->eq(0)->text());
        self::assertStringContainsString('Ouverte', $lignes->eq(0)->text());
        self::assertStringContainsString('Résolue', $lignes->eq(1)->text());
        self::assertCount(1, $this->client->getCrawler()->filter('[data-relier]'), 'Seule l\'anomalie ouverte se relie.');
        self::assertSelectorExists('[data-relier] label');
    }

    public function testRelierDepuisLeSuiviRamenesAuSuivi(): void
    {
        $this->ouvrirSession('admin');
        $import = $this->unImport();
        $this->uneAnomalieInconnue($import, 3, 'C999');
        $this->client->request('GET', '/imports/' . $import);
        $formulaire = $this->client->getCrawler()->filter('[data-relier]')->selectButton('Relier')->form(['id_interne' => $this->collaborateur]);

        $this->client->submit($formulaire);

        self::assertResponseRedirects('/imports/' . $import, 303);
        self::assertSame(1, $this->compter('correspondance'));
        self::assertSame('C999', $this->connexion()->fetchOne('SELECT cle_source FROM correspondance'));
    }

    private function uneAnomalieInconnue(string $import, int $ligne, string $cle, bool $resolue = false): void
    {
        $this->connexion()->insert('anomalie', [
            'id' => Uuid::v7()->toRfc4122(), 'import_id' => $import, 'ligne' => $ligne, 'type' => 'identifiant_inconnu',
            'message' => 'Colonne « collaborateur » : inconnue', 'resolue' => $resolue,
            'type_objet_reference' => 'collaborateurs', 'cle_reference' => $cle,
        ], ['resolue' => \Doctrine\DBAL\ParameterType::BOOLEAN]);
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
