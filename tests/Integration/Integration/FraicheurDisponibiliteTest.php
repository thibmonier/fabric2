<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\LotImport;
use App\Integration\Domain\SourceAdapter;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\Transaction;
use App\Integration\Domain\TypeObjet;
use App\Integration\Domain\ValidateurLigne;
use App\Integration\Infrastructure\Doctrine\DbalFraicheurSources;
use App\Integration\Infrastructure\Storage\StockageFichiersLocal;
use App\Shared\Application\FraicheurSource;
use App\Shared\Domain\RaisonIndisponibilite;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\ProjetsModifiesEnMemoire;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-068 CA-1, CA-3, CA-4, CA-6 : disponibilité d'une source sur PostgreSQL réel, horloge injectée ; un import en échec ne supprime rien.
final class FraicheurDisponibiliteTest extends KernelTestCase
{
    use ResetDatabase;

    private const string MAINTENANT = '2027-01-19 10:00:00+01:00';
    private const string MIGRATION = 'DoctrineMigrations\Version20270110080100';

    public function testUnImportRecentEtReussiRendLaSourceDisponible(): void
    {
        $this->importer('float_api', 'applique', '2027-01-18 06:00:00+01:00');

        $float = $this->source('float_api');

        self::assertTrue($float->disponible);
        self::assertNull($float->raison);
    }

    // CA-1
    public function testUnImportEnEchecApresUnReussiGardeLaDerniereValeurConnue(): void
    {
        $this->importer('float_api', 'applique', '2027-01-14 06:00:00+01:00');
        $this->importer('float_api', 'rejete', '2027-01-18 06:00:00+01:00');

        $float = $this->source('float_api');

        self::assertFalse($float->disponible);
        self::assertSame(RaisonIndisponibilite::ImportEnEchec, $float->raison);
        self::assertEquals(new \DateTimeImmutable('2027-01-14 06:00:00+01:00'), $float->derniereLe);
    }

    // CA-3
    public function testUnImportReussiApresUnEchecRetablitLaSource(): void
    {
        $this->importer('float_api', 'rejete', '2027-01-18 06:00:00+01:00');
        $this->importer('float_api', 'applique', '2027-01-19 06:00:00+01:00');

        self::assertTrue($this->source('float_api')->disponible);
    }

    public function testAucunImportDepuisPlusDeQuaranteHuitHeuresOuvreesRendLaSourceIndisponible(): void
    {
        $this->importer('float_api', 'applique', '2027-01-14 06:00:00+01:00');

        $float = $this->source('float_api');

        self::assertFalse($float->disponible);
        self::assertSame(RaisonIndisponibilite::AucunImportRecent, $float->raison);
    }

    public function testLeWeekEndNeCompteNiPourLeSeuilNiPourLaDate(): void
    {
        // Vendredi 15/01 18:00 → mardi 19/01 10:00 : 6 h + 24 h + 10 h = 40 h ouvrées.
        $this->importer('float_api', 'applique', '2027-01-15 18:00:00+01:00');

        self::assertTrue($this->source('float_api')->disponible);
    }

    // CA-4
    public function testUneSourceJamaisImporteeEstSansDonneeEtNonDisponible(): void
    {
        $float = $this->source('float_api');

        self::assertFalse($float->disponible);
        self::assertSame(RaisonIndisponibilite::AucuneDonnee, $float->raison);
        self::assertNull($float->derniereLe);
    }

    public function testLeSeuilSeLitDansLaTableSeuilSansRedeploiement(): void
    {
        $this->importer('float_api', 'applique', '2027-01-18 06:00:00+01:00');
        self::assertTrue($this->source('float_api')->disponible);

        $this->connexion()->executeStatement("UPDATE seuil SET valeur = 12 WHERE regle = 'source_indisponible'");

        self::assertFalse($this->source('float_api')->disponible);
    }

    public function testLeSeuilEstSemeParLaMigrationEtElleEstReversible(): void
    {
        self::assertSame(['48.00', 'heures_ouvrees'], $this->connexion()->fetchNumeric("SELECT valeur, unite FROM seuil WHERE regle = 'source_indisponible' AND niveau = 'orange'"));

        $this->executer('down');
        self::assertSame(0, $this->connexion()->fetchOne("SELECT COUNT(*) FROM seuil WHERE regle = 'source_indisponible'"));
        $this->executer('up');
        self::assertSame(1, $this->connexion()->fetchOne("SELECT COUNT(*) FROM seuil WHERE regle = 'source_indisponible'"));
    }

    // CA-1, NFR : un import en échec ne supprime, ne modifie et ne masque rien de ce que le dernier import réussi a écrit.
    public function testUnImportEnEchecNeSupprimeAucuneDonnee(): void
    {
        $this->poserUnClient();
        $avant = $this->connexion()->fetchAllAssociative('SELECT id, nom FROM client ORDER BY nom');
        self::assertCount(1, $avant);

        $rejete = $this->rejeter(new class implements SourceAdapter {
            public function verifier(string $emplacement, TypeObjet $type, string $source = ''): void {}

            public function lire(string $emplacement, string $source, TypeObjet $type): LotImport
            {
                throw FichierInvalide::illisible();
            }
        });

        self::assertSame(StatutImport::Rejete, $rejete->statut);
        self::assertSame($avant, $this->connexion()->fetchAllAssociative('SELECT id, nom FROM client ORDER BY nom'));
    }

    private function poserUnClient(): void
    {
        $source = self::getContainer()->get(SourceRepository::class)->parCode('csv_everwin') ?? throw new \LogicException('csv_everwin');
        self::getContainer()->get(EcritureDonnees::class)->appliquer($source, TypeObjet::Clients, [new \App\Integration\Domain\LigneImport(2, ['cle_source' => 'Atelier Lumière Démo', 'nom' => 'Atelier Lumière Démo'])]);
    }

    private function rejeter(SourceAdapter $adaptateur): Import
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $source = self::getContainer()->get(SourceRepository::class)->parCode('csv_everwin') ?? throw new \LogicException('csv_everwin');
        $import = Import::recevoir($imports->prochaineIdentite(), $source, TypeObjet::Clients, new \DateTimeImmutable(self::MAINTENANT));
        $imports->enregistrer($import);
        (new ImporterLotHandler($imports, $adaptateur, new ValidateurLigne(), self::getContainer()->get(EcritureDonnees::class), new StockageFichiersLocal(sys_get_temp_dir() . '/fraicheur-test'), new HorlogeFixe(), self::getContainer()->get(Transaction::class), new ProjetsModifiesEnMemoire()))(new ImporterLot($import->id, '/inexistant.csv'));

        return $imports->parId($import->id) ?? $import;
    }

    private function source(string $code): FraicheurSource
    {
        $service = new DbalFraicheurSources($this->connexion(), new HorlogeFixe(new \DateTimeImmutable(self::MAINTENANT)));
        foreach ($service->parSource() as $source) {
            if ($source->code === $code) {
                return $source;
            }
        }

        throw new \LogicException($code . ' absente de la liste.');
    }

    private function importer(string $code, string $statut, string $le): void
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $source = self::getContainer()->get(SourceRepository::class)->parCode($code) ?? throw new \LogicException($code);
        $date = new \DateTimeImmutable($le);
        $import = Import::recevoir($imports->prochaineIdentite(), $source, TypeObjet::Affectations, $date);
        $import->valider();
        'applique' === $statut ? $import->appliquer(10, $date) : $import->rejeter();
        $imports->enregistrer($import);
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
