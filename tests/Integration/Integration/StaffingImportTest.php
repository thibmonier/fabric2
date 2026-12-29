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

// US-010 : import des affectations et des absences par le format commun (CA-4), upsert, PostgreSQL réel.
final class StaffingImportTest extends KernelTestCase
{
    use ResetDatabase;

    private string $dossier;
    private Source $source;

    protected function setUp(): void
    {
        $this->dossier = sys_get_temp_dir() . '/staffing-test-' . bin2hex(random_bytes(4));
        $this->source = new Source(Uuid::v7()->toRfc4122(), 'csv_float', 'csv_float');
        $this->entityManager()->persist($this->source);
        $this->entityManager()->flush();
        $this->importer(JeuDeDonnees::clients(), TypeObjet::Clients);
        $this->importer(JeuDeDonnees::collaborateurs(), TypeObjet::Collaborateurs);
        $this->importer(JeuDeDonnees::projets(), TypeObjet::Projets);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dossier . '/*') ?: [] as $fichier) {
            unlink($fichier);
        }
        @rmdir($this->dossier);
    }

    public function testLesAffectationsSontEcritesParSemaineAvecLeurNature(): void
    {
        $this->importer([$this->affectation(2, 'A1', ['nature' => 'ferme']), $this->affectation(3, 'A2', ['semaine' => '2027-01-25', 'jours' => '2.5', 'nature' => 'provisoire'])], TypeObjet::Affectations);

        self::assertSame(
            [['semaine' => '2027-01-18', 'jours' => '5.00', 'nature' => 'ferme'], ['semaine' => '2027-01-25', 'jours' => '2.50', 'nature' => 'provisoire']],
            $this->connexion()->fetchAllAssociative('SELECT semaine, jours, nature FROM affectation ORDER BY semaine'),
        );
    }

    public function testUneAffectationVersUnProjetInconnuEstUneAnomalieIdentifiantInconnu(): void
    {
        $this->importer([$this->affectation(2, 'A1', ['projet' => 'P-INCONNU'])], TypeObjet::Affectations);

        self::assertSame(0, $this->compter('affectation'));
        self::assertSame('identifiant_inconnu', $this->connexion()->fetchOne('SELECT type FROM anomalie'));
    }

    public function testUneAffectationDUneSemaineQuiNEstPasUnLundiEstUneAnomalieDeValeur(): void
    {
        $this->importer([$this->affectation(2, 'A1', ['semaine' => '2027-01-20'])], TypeObjet::Affectations);

        self::assertSame(0, $this->compter('affectation'));
        self::assertSame('valeur', $this->connexion()->fetchOne('SELECT type FROM anomalie'));
    }

    public function testLesAbsencesSontEcritesSansAucunMotif(): void
    {
        $this->importer([new LigneImport(2, ['cle_source' => 'AB1', 'collaborateur' => 'C1', 'semaine' => '2027-02-01', 'jours' => '5', 'motif' => 'maladie'])], TypeObjet::Absences);

        self::assertSame([['semaine' => '2027-02-01', 'jours' => '5.00']], $this->connexion()->fetchAllAssociative('SELECT semaine, jours FROM absence'));
        $colonnes = $this->connexion()->fetchFirstColumn("SELECT column_name FROM information_schema.columns WHERE table_name = 'absence'");
        self::assertNotContains('motif', $colonnes);
    }

    public function testRedeposerUneAffectationCorrigeeNeLaDupliquePas(): void
    {
        $this->importer([$this->affectation(2, 'A1', ['jours' => '5'])], TypeObjet::Affectations);
        $this->importer([$this->affectation(2, 'A1', ['jours' => '3'])], TypeObjet::Affectations);

        self::assertSame(1, $this->compter('affectation'));
        self::assertSame('3.00', $this->connexion()->fetchOne('SELECT jours FROM affectation'));
    }

    /** @param array<string, string> $valeurs */
    private function affectation(int $numero, string $cle, array $valeurs): LigneImport
    {
        return new LigneImport($numero, $valeurs + ['cle_source' => $cle, 'collaborateur' => 'C1', 'projet' => 'P1', 'semaine' => '2027-01-18', 'jours' => '5', 'nature' => 'ferme']);
    }

    /** @param list<LigneImport> $lignes */
    private function importer(array $lignes, TypeObjet $type): Import
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $import = Import::recevoir($imports->prochaineIdentite(), $this->source, $type, new \DateTimeImmutable());
        $imports->enregistrer($import);
        $handler = new ImporterLotHandler(
            $imports,
            new AdaptateurFictif($lignes),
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
