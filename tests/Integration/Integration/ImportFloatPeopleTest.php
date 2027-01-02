<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\AffectationsFloat;
use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\SourceAdapter;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\Transaction;
use App\Integration\Domain\TypeObjet;
use App\Integration\Domain\ValidateurLigne;
use App\Integration\Infrastructure\AdaptateurParSource;
use App\Integration\Infrastructure\Csv\CsvSourceAdapter;
use App\Integration\Infrastructure\Float\FloatPeopleSourceAdapter;
use App\Integration\Infrastructure\Float\FloatSourceAdapter;
use App\Integration\Infrastructure\Storage\StockageFichiersLocal;
use App\Shared\Application\FraicheurSources;
use App\Tests\Support\Integration\AdaptateurFictif;
use App\Tests\Support\Integration\HorlogeFixe;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-067 : l'export « people » de Float traverse les mêmes handlers et la même base que les autres sources (CA-2 à CA-6).
final class ImportFloatPeopleTest extends KernelTestCase
{
    use ResetDatabase;

    private const string EXPORT = __DIR__ . '/../../../fixtures/float-people/export-fictif.csv';
    private const string MIGRATION = 'DoctrineMigrations\Version20270110030000';

    public function testLaMigrationSemeLaSourceEtLaDateDesDonnees(): void
    {
        self::assertSame('Float (export CSV)', $this->connexion()->fetchOne("SELECT libelle FROM source WHERE code = 'float-people'"));
        self::assertSame(1, $this->connexion()->fetchOne("SELECT COUNT(*) FROM information_schema.columns WHERE table_name = 'import' AND column_name = 'donnees_au'"));
    }

    public function testLaMigrationEstReversible(): void
    {
        $this->executer('down');
        self::assertSame(0, $this->connexion()->fetchOne("SELECT COUNT(*) FROM source WHERE code = 'float-people'"));
        self::assertSame(0, $this->connexion()->fetchOne("SELECT COUNT(*) FROM information_schema.columns WHERE table_name = 'import' AND column_name = 'donnees_au'"));

        $this->executer('up');
        self::assertSame(1, $this->connexion()->fetchOne("SELECT COUNT(*) FROM source WHERE code = 'float-people'"));
    }

    // CA-2, CA-4, CA-5
    public function testLesAffectationsSontEcritesEtLesCasLimitesDeviennentDesAnomalies(): void
    {
        $this->poserLeReferentiel();

        $import = $this->importer(TypeObjet::Affectations);

        self::assertSame(StatutImport::Applique, $import->statut);
        self::assertSame(
            [['Ambre Quenelle', '2027-01-04', '5.00', 'ferme'], ['Ambre Quenelle', '2027-01-11', '2.50', 'ferme'], ['Basile Tournesol', '2027-01-04', '4.00', 'ferme']],
            $this->connexion()->fetchAllNumeric('SELECT c.nom_affiche, a.semaine, a.jours, a.nature FROM affectation a JOIN collaborateur c ON c.id = a.collaborateur_id ORDER BY c.nom_affiche, a.semaine'),
        );
        $anomalies = $this->connexion()->fetchAllKeyValue('SELECT type, cle_reference FROM anomalie ORDER BY type');
        self::assertSame(['identifiant_inconnu' => 'Client Inconnu / Projet Inconnu', 'total_incoherent' => null], $anomalies);
    }

    // CA-3
    public function testLesAbsencesSontEcritesSansMotif(): void
    {
        $this->poserLeReferentiel();

        $this->importer(TypeObjet::Absences);

        self::assertSame(
            [['Ambre Quenelle', '2027-01-18', '5.00'], ['Capucine Ravioli', '2027-01-11', '2.00']],
            $this->connexion()->fetchAllNumeric('SELECT c.nom_affiche, a.semaine, a.jours FROM absence a JOIN collaborateur c ON c.id = a.collaborateur_id ORDER BY c.nom_affiche'),
        );
        self::assertSame(0, $this->connexion()->fetchOne('SELECT COUNT(*) FROM anomalie'));
    }

    // CA-6 : aucune affectation dupliquée et même résultat au rejeu.
    public function testRejouerLExportNeDupliqueRien(): void
    {
        $this->poserLeReferentiel();
        $this->importer(TypeObjet::Affectations);
        $this->importer(TypeObjet::Absences);

        $this->importer(TypeObjet::Affectations);
        $this->importer(TypeObjet::Absences);

        self::assertSame(3, $this->connexion()->fetchOne('SELECT COUNT(*) FROM affectation'));
        self::assertSame(2, $this->connexion()->fetchOne('SELECT COUNT(*) FROM absence'));
    }

    public function testLaFraicheurDeLaSourceEstLaDateDExportDuPreambule(): void
    {
        $this->poserLeReferentiel();
        $this->importer(TypeObjet::Affectations);
        // Les imports de référentiel n'ont pas de date de données : seule la date d'export de l'export Float doit faire la fraîcheur.
        $this->connexion()->executeStatement("DELETE FROM import WHERE type_objet IN ('clients', 'collaborateurs', 'projets')");

        $fraicheur = array_values(array_filter(self::getContainer()->get(FraicheurSources::class)->parSource(), static fn($s): bool => 'float-people' === $s->code));

        self::assertEquals(new \DateTimeImmutable('2027-01-02T10:21:00+01:00'), $fraicheur[0]->derniereLe);
    }

    private function poserLeReferentiel(): void
    {
        $this->importer(TypeObjet::Clients, new AdaptateurFictif([
            new LigneImport(2, ['cle_source' => 'Atelier Lumière Démo', 'nom' => 'Atelier Lumière Démo']),
            new LigneImport(3, ['cle_source' => 'Brume Démo', 'nom' => 'Brume Démo']),
        ]));
        $this->importer(TypeObjet::Collaborateurs, new AdaptateurFictif(array_map(
            static fn(int $i, string $nom): LigneImport => new LigneImport($i + 2, ['cle_source' => $nom, 'code' => 'C00' . $i, 'nom_affiche' => $nom, 'facturable' => 'oui', 'capacite_hebdo_jours' => '5', 'profil' => 'dev']),
            [1, 2, 3],
            ['Ambre Quenelle', 'Basile Tournesol', 'Capucine Ravioli'],
        )));
        $this->importer(TypeObjet::Projets, new AdaptateurFictif([
            $this->projet(2, 'Atelier Lumière Démo', 'Refonte Portail', 'P001'),
            $this->projet(3, 'Brume Démo', 'Migration Nuage', 'P002'),
        ]));
    }

    private function projet(int $ligne, string $client, string $nom, string $code): LigneImport
    {
        return new LigneImport($ligne, [
            'cle_source' => $client . ' / ' . $nom, 'code' => $code, 'nom' => $nom, 'client' => $client, 'type' => 'forfait', 'chef_projet' => 'camille-cp',
            'montant_contrat' => '1000', 'debut' => '2026-01-05', 'fin_prevue' => '', 'cout_prevu' => '', 'achats' => '',
        ]);
    }

    /** @param ?SourceAdapter $adaptateur un jeu tout fait (référentiel) ; sinon l'export fictif est lu par l'adaptateur réel */
    private function importer(TypeObjet $type, ?SourceAdapter $adaptateur = null): Import
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $source = self::getContainer()->get(SourceRepository::class)->parCode('float-people') ?? throw new \LogicException('float-people est semée par migration.');
        $import = Import::recevoir($imports->prochaineIdentite(), $source, $type, new \DateTimeImmutable());
        $imports->enregistrer($import);
        (new ImporterLotHandler(
            $imports,
            $adaptateur ?? $this->adaptateurReel(),
            new ValidateurLigne(),
            self::getContainer()->get(EcritureDonnees::class),
            new StockageFichiersLocal(sys_get_temp_dir() . '/people-test'),
            new HorlogeFixe(new \DateTimeImmutable('2027-01-04T08:00:00+01:00')),
            self::getContainer()->get(Transaction::class),
            new \App\Tests\Support\Projet\ProjetsModifiesEnMemoire(),
        ))(new ImporterLot($import->id, self::EXPORT));

        return $imports->parId($import->id) ?? $import;
    }

    private function adaptateurReel(): SourceAdapter
    {
        $aucune = new class implements AffectationsFloat {
            public function allocations(): iterable
            {
                return [];
            }
        };

        return new AdaptateurParSource(new CsvSourceAdapter(), new FloatSourceAdapter($aucune, new HorlogeFixe()), new FloatPeopleSourceAdapter());
    }

    private function executer(string $sens): void
    {
        /** @var class-string<AbstractMigration> $classe */
        $classe = self::MIGRATION;
        $migration = new $classe($this->connexion(), new NullLogger());
        $migration->{$sens}(new Schema());
        foreach ($migration->getSql() as $requete) {
            $this->connexion()->executeStatement($requete->getStatement());
        }
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
