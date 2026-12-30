<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\AffectationsFloat;
use App\Integration\Domain\AllocationFloat;
use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\Transaction;
use App\Integration\Domain\TypeObjet;
use App\Integration\Domain\ValidateurLigne;
use App\Integration\Infrastructure\AdaptateurParSource;
use App\Integration\Infrastructure\Csv\CsvSourceAdapter;
use App\Integration\Infrastructure\Float\FloatSourceAdapter;
use App\Integration\Infrastructure\Storage\StockageFichiersLocal;
use App\Tests\Support\Integration\AdaptateurFictif;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Integration\JeuDeDonnees;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-024 CA-1 et CA-2 : les allocations Float passent par le format commun, le même handler et la même base que le CSV.
final class ImportFloatTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLesAllocationsSontAppliqueesEtUnePersonneInconnueDevientUneAnomalie(): void
    {
        $this->poserLeReferentielDansLaSourceFloat();

        $import = $this->importerDepuisFloat([
            new AllocationFloat('F1', 'C1', 'P1', '2027-01-04', '2027-01-08', 8.0, true),
            new AllocationFloat('F2', 'F999', 'P1', '2027-01-04', '2027-01-08', 8.0, true),
        ]);

        self::assertSame(StatutImport::Applique, $import->statut);
        self::assertSame([['semaine' => '2027-01-04', 'jours' => '5.00', 'nature' => 'ferme']], $this->connexion()->fetchAllAssociative('SELECT semaine, jours, nature FROM affectation'));
        self::assertSame(['identifiant_inconnu'], $this->connexion()->fetchFirstColumn('SELECT type FROM anomalie'));
    }

    public function testReimporterLesMemesAllocationsNeDupliquePas(): void
    {
        $this->poserLeReferentielDansLaSourceFloat();
        $allocations = [new AllocationFloat('F1', 'C1', 'P1', '2027-01-04', '2027-01-08', 8.0, true)];

        $this->importerDepuisFloat($allocations);
        $this->importerDepuisFloat($allocations);

        self::assertSame(1, $this->connexion()->fetchOne('SELECT COUNT(*) FROM affectation'));
    }

    // CA-5 : un jeton refusé rejette l'import, sans écrire ; le suivant peut démarrer (rien ne reste « en cours »).
    public function testUnJetonRefuseRejetteLImportSansRienEcrireNiBloquerLeSuivant(): void
    {
        $import = $this->importerDepuisFloatQuiRefuse();

        self::assertSame(StatutImport::Rejete, $import->statut);
        self::assertSame(0, $this->connexion()->fetchOne('SELECT COUNT(*) FROM affectation'));
        $source = self::getContainer()->get(SourceRepository::class)->parCode('float_api') ?? throw new \LogicException('float_api');
        self::assertFalse(self::getContainer()->get(ImportRepository::class)->enCoursPour($source));
    }

    private function poserLeReferentielDansLaSourceFloat(): void
    {
        $source = self::getContainer()->get(SourceRepository::class)->parCode('float_api') ?? throw new \LogicException('float_api est semée par migration.');
        foreach ([[JeuDeDonnees::clients(), TypeObjet::Clients], [JeuDeDonnees::collaborateurs(), TypeObjet::Collaborateurs], [JeuDeDonnees::projets(), TypeObjet::Projets]] as [$lignes, $type]) {
            $this->importer($source->code, $type, new AdaptateurFictif($lignes));
        }
    }

    /** @param list<AllocationFloat> $allocations */
    private function importerDepuisFloat(array $allocations): Import
    {
        $float = new FloatSourceAdapter(new class ($allocations) implements AffectationsFloat {
            /** @param list<AllocationFloat> $allocations */
            public function __construct(private readonly array $allocations) {}

            public function allocations(): iterable
            {
                return $this->allocations;
            }
        }, new HorlogeFixe());

        return $this->importer('float_api', TypeObjet::Affectations, new AdaptateurParSource(new CsvSourceAdapter(), $float));
    }

    private function importerDepuisFloatQuiRefuse(): Import
    {
        $float = new FloatSourceAdapter(new class implements AffectationsFloat {
            public function allocations(): iterable
            {
                throw \App\Integration\Domain\JetonFloatRefuse::refuse();
            }
        }, new HorlogeFixe());

        return $this->importer('float_api', TypeObjet::Affectations, new AdaptateurParSource(new CsvSourceAdapter(), $float));
    }

    private function importer(string $code, TypeObjet $type, \App\Integration\Domain\SourceAdapter $adaptateur): Import
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $source = self::getContainer()->get(SourceRepository::class)->parCode($code) ?? throw new \LogicException($code);
        $import = Import::recevoir($imports->prochaineIdentite(), $source, $type, new \DateTimeImmutable());
        $imports->enregistrer($import);
        // L'adaptateur Float ignore l'emplacement : rien n'est déposé, rien n'est à supprimer.
        (new ImporterLotHandler(
            $imports,
            $adaptateur,
            new ValidateurLigne(),
            self::getContainer()->get(EcritureDonnees::class),
            new StockageFichiersLocal(sys_get_temp_dir() . '/float-test'),
            new HorlogeFixe(),
            self::getContainer()->get(Transaction::class),
            new \App\Tests\Support\Projet\ProjetsModifiesEnMemoire(),
        ))(new ImporterLot($import->id, 'float://api'));

        return $imports->parId($import->id) ?? $import;
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
