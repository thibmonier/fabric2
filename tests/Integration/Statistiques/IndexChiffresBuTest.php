<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

// Technique 3 : les chiffres de la BU filtrent ces colonnes seules (DbalChiffresBuLecture) ; sans index propre, parcours séquentiel.
final class IndexChiffresBuTest extends KernelTestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function colonnes(): iterable
    {
        yield 'temps.jour' => ['temps', 'jour'];
        yield 'absence.semaine' => ['absence', 'semaine'];
        yield 'affectation.semaine' => ['affectation', 'semaine'];
        yield 'echeance.date_facturation' => ['echeance', 'date_facturation'];
    }

    #[DataProvider('colonnes')]
    public function testUnIndexCommenceParLaColonneFiltree(string $table, string $colonne): void
    {
        $connexion = self::getContainer()->get(Connection::class);
        self::assertInstanceOf(Connection::class, $connexion);

        $premieresColonnes = $connexion->fetchFirstColumn(
            "SELECT (string_to_array(split_part(split_part(indexdef, '(', 2), ')', 1), ', '))[1] FROM pg_indexes WHERE schemaname = current_schema() AND tablename = :table",
            ['table' => $table],
        );

        self::assertContains($colonne, $premieresColonnes);
    }
}
