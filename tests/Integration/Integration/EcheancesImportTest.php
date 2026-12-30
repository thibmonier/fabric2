<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\Source;
use App\Integration\Domain\SourceAdapter;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\Transaction;
use App\Integration\Domain\TypeObjet;
use App\Integration\Domain\ValidateurLigne;
use App\Integration\Infrastructure\Storage\StockageFichiersLocal;
use App\Tests\Support\Integration\AdaptateurFictif;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Integration\JeuDeDonnees;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-009 : import des échéances par le format commun (CA-1, CA-5), upsert sans doublon au rejeu, PostgreSQL réel.
final class EcheancesImportTest extends KernelTestCase
{
    use ResetDatabase;

    private string $dossier;
    private Source $source;

    protected function setUp(): void
    {
        $this->dossier = sys_get_temp_dir() . '/echeances-test-' . bin2hex(random_bytes(4));
        $this->source = new Source(Uuid::v7()->toRfc4122(), 'csv_everwin', 'csv_everwin');
        $this->entityManager()->persist($this->source);
        $this->entityManager()->flush();
        $this->importer(new AdaptateurFictif(JeuDeDonnees::clients()), TypeObjet::Clients);
        $this->importer(new AdaptateurFictif(JeuDeDonnees::projets()), TypeObjet::Projets);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dossier . '/*') ?: [] as $fichier) {
            unlink($fichier);
        }
        @rmdir($this->dossier);
    }

    public function testLesEcheancesImporteesSontEcritesAvecLeurStatutEtLeurDateDeFacturation(): void
    {
        $import = $this->importer(new AdaptateurFictif([
            $this->ligne(2, 'E1', ['statut' => 'encaissee', 'date_prevue' => '2026-09-15', 'montant' => '21600', 'date_facturation' => '2026-09-16']),
            $this->ligne(3, 'E2', ['statut' => 'a_facturer', 'date_prevue' => '2027-01-10', 'montant' => '14400.50']),
        ]), TypeObjet::Echeances);

        self::assertSame(StatutImport::Applique, $import->statut);
        $lignes = $this->connexion()->fetchAllAssociative('SELECT libelle, date_prevue, montant, statut, date_facturation FROM echeance ORDER BY date_prevue');
        self::assertSame(
            [
                ['libelle' => 'Échéance E1', 'date_prevue' => '2026-09-15', 'montant' => '21600.00', 'statut' => 'encaissee', 'date_facturation' => '2026-09-16'],
                ['libelle' => 'Échéance E2', 'date_prevue' => '2027-01-10', 'montant' => '14400.50', 'statut' => 'a_facturer', 'date_facturation' => null],
            ],
            $lignes,
        );
    }

    public function testUneEcheanceEncaisseeSansDateDeFacturationEstUneAnomalieEtNEstPasAppliquee(): void
    {
        $import = $this->importer(new AdaptateurFictif([
            $this->ligne(2, 'E1', ['statut' => 'encaissee', 'date_facturation' => '']),
            $this->ligne(3, 'E2', []),
        ]), TypeObjet::Echeances);

        self::assertSame(StatutImport::Applique, $import->statut);
        self::assertSame(1, $this->compter('echeance'));
        $anomalie = $this->connexion()->fetchAssociative('SELECT ligne, type, message FROM anomalie');
        self::assertIsArray($anomalie);
        self::assertSame(2, $anomalie['ligne']);
        self::assertSame('valeur', $anomalie['type']);
        self::assertIsString($anomalie['message']);
        self::assertStringContainsString('date_facturation', $anomalie['message']);
    }

    public function testUneEcheanceDUnProjetInconnuEstUneAnomalieIdentifiantInconnu(): void
    {
        $this->importer(new AdaptateurFictif([$this->ligne(2, 'E1', ['projet' => 'P-INCONNU'])]), TypeObjet::Echeances);

        self::assertSame(0, $this->compter('echeance'));
        self::assertSame('identifiant_inconnu', $this->connexion()->fetchOne('SELECT type FROM anomalie'));
    }

    public function testRejouerUnLotCorrigeMetAJourSansDupliquer(): void
    {
        $this->importer(new AdaptateurFictif([$this->ligne(2, 'E1', ['statut' => 'a_facturer'])]), TypeObjet::Echeances);
        $this->importer(new AdaptateurFictif([$this->ligne(2, 'E1', ['statut' => 'facturee', 'date_facturation' => '2027-01-12'])]), TypeObjet::Echeances);

        self::assertSame(1, $this->compter('echeance'));
        self::assertSame('facturee', $this->connexion()->fetchOne('SELECT statut FROM echeance'));
    }

    public function testLaBaseRefuseUneEcheanceFactureeSansDateDeFacturation(): void
    {
        $this->importer(new AdaptateurFictif([$this->ligne(2, 'E1', [])]), TypeObjet::Echeances);

        $this->expectException(\Doctrine\DBAL\Exception\DriverException::class);
        $this->expectExceptionMessage('echeance_facturation_chk');

        $this->connexion()->executeStatement("UPDATE echeance SET statut = 'encaissee', date_facturation = NULL");
    }

    /**
     * @param array<string, string> $valeurs
     */
    private function ligne(int $numero, string $cle, array $valeurs): LigneImport
    {
        return new LigneImport($numero, $valeurs + [
            'cle_source' => $cle, 'projet' => 'P1', 'libelle' => 'Échéance ' . $cle, 'date_prevue' => '2027-01-10',
            'montant' => '14400', 'statut' => 'a_facturer', 'date_facturation' => '',
        ]);
    }

    private function importer(SourceAdapter $adaptateur, TypeObjet $type): Import
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $import = Import::recevoir($imports->prochaineIdentite(), $this->source, $type, new \DateTimeImmutable());
        $imports->enregistrer($import);
        $handler = new ImporterLotHandler(
            $imports,
            $adaptateur,
            new ValidateurLigne(),
            self::getContainer()->get(EcritureDonnees::class),
            new StockageFichiersLocal($this->dossier),
            new HorlogeFixe(),
            self::getContainer()->get(Transaction::class),
            new \App\Tests\Support\Projet\ProjetsModifiesEnMemoire(),
        );
        $handler(new ImporterLot($import->id, 'inutile'));

        return $import;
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

    private function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
