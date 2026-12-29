<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure;

use App\Shared\Infrastructure\Doctrine\FiltreSchemaDbal;
use Doctrine\DBAL\Schema\Table;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;

// TASK-195 : les tables lues et écrites en DBAL sont déclarées par leurs dépôts (#[AutoconfigureTag('app.table_dbal', ['table' => …])]) ;
// le filtre les écarte du schéma ORM sans qu'aucun fichier commun ne les liste.
final class FiltreSchemaDbalTest extends TestCase
{
    public function testUneTableDbalDeclareeParUnDepotEstIgnoree(): void
    {
        self::assertFalse($this->filtre('note', 'jalon')('note'));
    }

    public function testUneTableOrmEstConservee(): void
    {
        self::assertTrue($this->filtre('note')('projet'));
    }

    public function testLaTableDesSessionsEstToujoursIgnoree(): void
    {
        self::assertFalse($this->filtre()('sessions'));
    }

    public function testUnObjetDeSchemaEstFiltreParSonNom(): void
    {
        $filtre = $this->filtre('note');

        self::assertFalse($filtre(new Table('note')));
        self::assertTrue($filtre(new Table('projet')));
    }

    public function testUnNomExactSeulementEstIgnore(): void
    {
        self::assertTrue($this->filtre('note')('notes_internes'));
    }

    private function filtre(string ...$tables): FiltreSchemaDbal
    {
        return new FiltreSchemaDbal(new ServiceLocator(array_fill_keys($tables, static fn (): null => null)));
    }
}
