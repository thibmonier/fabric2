<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure;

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

    private function adaptateur(): AdaptateurParSource
    {
        return new AdaptateurParSource(
            new AdaptateurFictif([new LigneImport(2, ['cle_source' => 'depuis-csv'])]),
            new AdaptateurFictif([new LigneImport(2, ['cle_source' => 'depuis-float'])]),
        );
    }
}
