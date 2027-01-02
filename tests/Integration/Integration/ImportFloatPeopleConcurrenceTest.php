<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Domain\Import;
use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\TypeObjet;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-067, TASK-514 : un export Float lance deux imports à la suite ; un second import du même type reste refusé.
final class ImportFloatPeopleConcurrenceTest extends KernelTestCase
{
    use ResetDatabase;

    private const string MIGRATION = 'DoctrineMigrations\Version20270110080000';

    public function testDeuxImportsEnCoursDeTypesDifferentsCoexistentPourLExportFloat(): void
    {
        $this->recevoir(TypeObjet::Affectations);
        $this->recevoir(TypeObjet::Absences);

        self::assertSame(2, $this->connexion()->fetchOne("SELECT COUNT(*) FROM import WHERE statut = 'recu'"));
    }

    public function testDeuxImportsEnCoursDuMemeTypeSontRefuses(): void
    {
        $this->recevoir(TypeObjet::Affectations);

        $this->expectException(ImportEnCours::class);
        $this->recevoir(TypeObjet::Affectations);
    }

    public function testLaMigrationEstReversible(): void
    {
        $this->executer('down');
        self::assertSame(1, $this->connexion()->fetchOne("SELECT COUNT(*) FROM pg_indexes WHERE indexname = 'import_un_seul_en_cours_idx'"));
        self::assertSame(0, $this->connexion()->fetchOne("SELECT COUNT(*) FROM pg_indexes WHERE indexname = 'import_un_en_cours_par_type_idx'"));

        $this->executer('up');
        self::assertSame(1, $this->connexion()->fetchOne("SELECT COUNT(*) FROM pg_indexes WHERE indexname = 'import_un_en_cours_par_type_idx'"));
    }

    private function recevoir(TypeObjet $type): void
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $source = self::getContainer()->get(SourceRepository::class)->parCode('float-people') ?? throw new \LogicException('float-people est semée par migration.');
        $imports->enregistrer(Import::recevoir($imports->prochaineIdentite(), $source, $type, new \DateTimeImmutable()));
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
