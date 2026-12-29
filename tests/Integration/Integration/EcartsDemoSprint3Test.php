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

// US-038 : les cinq écarts relevés à la démonstration du sprint 3 (imports, correspondances, en-tête, liste, accueil administrateur).
final class EcartsDemoSprint3Test extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private Source $source;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Administrateur démo', 'role' => Role::Administrateur]);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille Roux', 'role' => Role::ChefDeProjet]);
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->source = new Source(Uuid::v7()->toRfc4122(), 'csv_everwin', 'Outil de temps');
        $entityManager->persist($this->source);
        $entityManager->flush();
    }

    // CA-1
    public function testLeChampFichierEstUnBoutonParcourirEnFrancaisAccessibleAuClavier(): void
    {
        $this->ouvrirSession('admin');

        $this->client->request('GET', '/imports');

        self::assertSelectorTextContains('[data-controller="fichier"] label.fichier .fichier__parcourir', 'Parcourir');
        self::assertSelectorTextContains('label.fichier [data-fichier-target="nom"]', 'Aucun fichier choisi');
        self::assertSelectorExists('label.fichier input[type=file][name=fichier].sr-only[required]');
    }

    // CA-1
    public function testLeSuiviDesImportsAffichePourChaqueLotLeNomDeSonFichier(): void
    {
        $this->ouvrirSession('admin');
        $this->unImport('temps-2027-w02.csv');
        $this->unImport(null);

        $this->client->request('GET', '/imports');

        self::assertSelectorExists('table.table-donnees th[scope=col]:nth-child(4)');
        self::assertSame('Fichier', trim($this->client->getCrawler()->filter('table.table-donnees thead th')->eq(3)->text()));
        $cellules = $this->client->getCrawler()->filter('table.table-donnees [data-fichier]')->each(static fn($c): string => trim($c->text()));
        self::assertEqualsCanonicalizing(['temps-2027-w02.csv', '—'], $cellules);
    }

    // CA-2
    public function testLesCorrespondancesListentLesIdentifiantsInconnusAvecRattacherParLigne(): void
    {
        $this->ouvrirSession('admin');
        $this->unCollaborateur('C001');
        $this->uneAnomalieInconnue($this->unImport('temps.csv'), 'C999', 3);
        $this->uneAnomalieInconnue($this->unImport('temps2.csv'), 'C999', 5);

        $crawler = $this->client->request('GET', '/correspondances');

        self::assertSelectorTextContains('main .titre-page, main h1', 'Correspondances');
        self::assertSelectorTextContains('main', '1 identifiant inconnu à rattacher à un objet interne');
        self::assertSelectorCount(1, '[data-identifiant-inconnu]');
        $ligne = $crawler->filter('[data-identifiant-inconnu]');
        self::assertStringContainsString('C999', $ligne->text());
        self::assertStringContainsString('2 lignes', $ligne->text());
        self::assertStringStartsWith('Rattacher', trim($ligne->filter('button[type=submit]')->text()));
        self::assertSame('Rattacher C999 à un objet interne', $ligne->filter('select[name=id_interne]')->attr('aria-label'));
        self::assertStringContainsString('Collaborateur 001', $ligne->filter('select')->text());
    }

    // CA-2
    public function testRattacherEnregistreLaCorrespondanceEtRetireLIdentifiantDeLaListe(): void
    {
        $this->ouvrirSession('admin');
        $collaborateur = $this->unCollaborateur('C001');
        $this->uneAnomalieInconnue($this->unImport('temps.csv'), 'C999', 3);
        $crawler = $this->client->request('GET', '/correspondances');

        $formulaire = $crawler->filter('[data-identifiant-inconnu] form')->form(['id_interne' => $collaborateur]);
        $this->client->submit($formulaire);

        self::assertResponseRedirects('/correspondances');
        $this->client->followRedirect();
        self::assertSelectorNotExists('[data-identifiant-inconnu]');
        self::assertSelectorTextContains('main', 'Aucun identifiant inconnu à rattacher');
        self::assertSelectorTextContains('[data-correspondance]', 'C999');
    }

    // CA-2
    public function testLeLibelleObjetDeLApplicationNEstPasDecaleParSonTexteDAide(): void
    {
        $this->ouvrirSession('admin');

        $this->client->request('GET', '/correspondances');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.champ #aide-interne');
        self::assertSelectorExists('form .formulaire__aide#aide-interne');
        self::assertSelectorExists('select#champ-interne[aria-describedby=aide-interne]');
    }

    // CA-3
    public function testLEnteteIndiqueLHeureDuDernierImportTermine(): void
    {
        $this->ouvrirSession('camille-cp');
        $id = $this->unImport('temps.csv');
        self::getContainer()->get(Connection::class)->executeStatement("UPDATE import SET statut = 'applique', applique_le = '2027-01-18 05:00:00+00' WHERE id = :id", ['id' => $id]);

        $this->client->request('GET', '/accueil');

        self::assertSelectorTextSame('.coque__donnees-fictives', 'Données fictives · import du 18/01 à 06:00');
    }

    // CA-3
    public function testLEnteteSansImportTermineGardeDonneesFictives(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/accueil');

        self::assertSelectorTextSame('.coque__donnees-fictives', 'Données fictives');
    }

    // CA-3
    public function testLAdministrateurNAPasLaRechercheDeProjetsEtLeChefDeProjetLAGarde(): void
    {
        $this->ouvrirSession('admin');
        $this->client->request('GET', '/accueil');
        self::assertSelectorNotExists('header.coque__entete form[role=search]');

        $this->ouvrirSession('camille-cp');
        $this->client->request('GET', '/accueil');
        self::assertSelectorExists('header.coque__entete form[role=search] input[name=q]');
    }

    // CA-4
    public function testLaMargeFinaleTientSurUneLigne(): void
    {
        $css = (string) file_get_contents(__DIR__ . '/../../../assets/styles/liste-projets.css');

        self::assertMatchesRegularExpression('/\.marge\b[^{]*\{[^}]*white-space:\s*nowrap/s', $css);
        self::assertMatchesRegularExpression('/\.marge \.sous-ligne\b[^{]*\{[^}]*display:\s*block/s', $css);
    }

    // CA-5
    public function testLAccueilAdministrateurMontreLesIdentifiantsARattacherAvecBadgeEtFleches(): void
    {
        $this->ouvrirSession('admin');
        $this->uneAnomalieInconnue($this->unImport('temps.csv'), 'C999', 3);

        $this->client->request('GET', '/accueil');

        self::assertSelectorTextContains('.kpi__libelle', 'Dernière importation');
        self::assertSelectorTextContains('main', 'Identifiants à rattacher');
        self::assertSelectorTextNotContains('main', 'Anomalies à traiter');
        self::assertSelectorExists('.kpi .badge--a-surveiller svg[aria-hidden=true]');
        self::assertSelectorTextContains('.kpi .badge--a-surveiller', 'À traiter');
        self::assertSelectorCount(2, 'main a.bouton--lien svg[aria-hidden=true]');
        self::assertSelectorTextContains('main a[href="/correspondances"]', 'Rattacher le 1 identifiant');
    }

    private function unImport(?string $nomFichier): string
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $import = Import::recevoir(Uuid::v7()->toRfc4122(), $this->source, TypeObjet::Temps, new \DateTimeImmutable());
        $import->nommer($nomFichier);
        // Appliqué : la contrainte « un seul import en cours par source » interdit deux imports reçus.
        $import->appliquer(10, new \DateTimeImmutable());
        $entityManager->persist($import);
        $entityManager->flush();

        return $import->id;
    }

    private function uneAnomalieInconnue(string $importId, string $cle, int $ligne): void
    {
        self::getContainer()->get(Connection::class)->insert('anomalie', [
            'id' => Uuid::v7()->toRfc4122(), 'import_id' => $importId, 'ligne' => $ligne, 'type' => 'identifiant_inconnu',
            'message' => 'Collaborateur inconnu', 'resolue' => 0, 'type_objet_reference' => 'collaborateurs', 'cle_reference' => $cle,
        ], ['resolue' => \Doctrine\DBAL\ParameterType::BOOLEAN]);
    }

    private function unCollaborateur(string $code): string
    {
        $id = Uuid::v7()->toRfc4122();
        self::getContainer()->get(Connection::class)->insert('collaborateur', [
            'id' => $id, 'source_id' => $this->source->id, 'cle_source' => $code, 'code' => $code,
            'nom_affiche' => 'Collaborateur 001', 'facturable' => 1, 'capacite_hebdo_jours' => '5',
        ]);

        return $id;
    }

    private function ouvrirSession(string $code): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $code]);
        self::assertResponseStatusCodeSame(201);
    }
}
