<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure;

use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\TypeObjet;
use App\Integration\Infrastructure\AdaptateurParSource;
use App\Tests\Support\Integration\AdaptateurFictif;
use PHPUnit\Framework\TestCase;

// ADR-004 : ImporterLotHandler reste inchangé, l'adaptateur est choisi par le code de la source.
final class AdaptateurParSourceTest extends TestCase
{
    public function testLaSourceFloatApiPasseParLAdaptateurFloat(): void
    {
        $lot = $this->adaptateur()->lire('float://api', 'float_api', TypeObjet::Affectations);

        self::assertSame('depuis-float', iterator_to_array($lot->lignes, false)[0]->cleSource());
    }

    public function testToutAutreCodeDeSourcePasseParLeCsv(): void
    {
        $lot = $this->adaptateur()->lire('/tmp/depot.csv', 'csv_everwin', TypeObjet::Affectations);

        self::assertSame('depuis-csv', iterator_to_array($lot->lignes, false)[0]->cleSource());
    }

    // US-067
    public function testLaSourceFloatPeoplePasseParLAdaptateurDeLExportPeople(): void
    {
        $lot = $this->adaptateur()->lire('/tmp/export.csv', 'float-people', TypeObjet::Affectations);

        self::assertSame('depuis-people', iterator_to_array($lot->lignes, false)[0]->cleSource());
    }

    public function testLeControleDeDepotSuitLaSourceDuFichier(): void
    {
        $people = new AdaptateurFictif([], FichierInvalide::illisible());

        $this->expectException(FichierInvalide::class);
        (new AdaptateurParSource(new AdaptateurFictif(), new AdaptateurFictif(), $people))->verifier('/tmp/export.csv', TypeObjet::Affectations, 'float-people');
    }

    public function testLeControleDeDepotDUneAutreSourceNInterrogePasLAdaptateurPeople(): void
    {
        $people = new AdaptateurFictif([], FichierInvalide::illisible());

        (new AdaptateurParSource(new AdaptateurFictif(), new AdaptateurFictif(), $people))->verifier('/tmp/depot.csv', TypeObjet::Clients, 'csv_everwin');

        $this->addToAssertionCount(1);
    }

    private function adaptateur(): AdaptateurParSource
    {
        return new AdaptateurParSource(
            new AdaptateurFictif([new LigneImport(2, ['cle_source' => 'depuis-csv'])]),
            new AdaptateurFictif([new LigneImport(2, ['cle_source' => 'depuis-float'])]),
            new AdaptateurFictif([new LigneImport(2, ['cle_source' => 'depuis-people'])]),
        );
    }
}
