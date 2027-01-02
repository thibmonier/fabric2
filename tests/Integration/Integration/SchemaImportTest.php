<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// Les contraintes de l'ERD existent bien dans la base migrée (le mapping ORM n'en déclare qu'une partie).
final class SchemaImportTest extends KernelTestCase
{
    use ResetDatabase;

    /** @return iterable<string, array{string}> */
    public static function tablesImportees(): iterable
    {
        foreach (['client', 'projet', 'lot', 'collaborateur', 'temps'] as $table) {
            yield $table => [$table];
        }
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('tablesImportees')]
    public function testChaqueDonneeImporteeEstUniqueParSourceEtCle(string $table): void
    {
        $uniques = $this->colonnesDesIndexUniques($table);

        self::assertContains('source_id,cle_source', $uniques);
    }

    public function testLesReferencesEntreTablesSontDesClesEtrangeres(): void
    {
        $cles = $this->connexion()->fetchFirstColumn(
            "SELECT conrelid::regclass || '->' || confrelid::regclass FROM pg_constraint WHERE contype = 'f'",
        );

        foreach (['temps->projet', 'temps->lot', 'temps->collaborateur', 'temps->source', 'projet->client', 'lot->projet', 'import->source', 'anomalie->import', 'client->source'] as $attendue) {
            self::assertContains($attendue, $cles, $attendue);
        }
    }

    // US-005 : un même fichier (empreinte SHA-256) n'est enregistré qu'une fois par source ; un seul import en cours par source.
    public function testUnImportEstUniqueParSourceEtEmpreinte(): void
    {
        self::assertContains('source_id,empreinte', $this->colonnesDesIndexUniques('import'));
    }

    // US-067 : l'index est par source et par type (un export Float lance les affectations puis les absences) ; la règle « un par source » des autres sources reste tenue par DeposerFichierHandler.
    public function testUnSeulImportEstEnCoursParSourceEtParType(): void
    {
        $definition = $this->connexion()->fetchOne("SELECT indexdef FROM pg_indexes WHERE tablename = 'import' AND indexname = 'import_un_en_cours_par_type_idx'");

        self::assertIsString($definition);
        self::assertStringContainsString('UNIQUE', $definition);
        self::assertStringContainsString('recu', $definition);
        self::assertStringContainsString('valide', $definition);
    }

    public function testLesIndexDeRecalculDuTempsExistent(): void
    {
        $index = $this->connexion()->fetchFirstColumn("SELECT indexname FROM pg_indexes WHERE tablename = 'temps'");

        self::assertContains('temps_projet_jour_idx', $index);
        self::assertContains('temps_collaborateur_jour_idx', $index);
    }

    /** @return list<string> */
    private function colonnesDesIndexUniques(string $table): array
    {
        /** @var list<string> $definitions */
        $definitions = $this->connexion()->fetchFirstColumn(
            'SELECT indexdef FROM pg_indexes WHERE tablename = :table AND indexdef LIKE \'CREATE UNIQUE%\'',
            ['table' => $table],
        );

        $colonnes = [];
        foreach ($definitions as $definition) {
            $colonnes[] = str_replace(' ', '', substr($definition, (int) strrpos($definition, '(') + 1, -1));
        }

        return $colonnes;
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
