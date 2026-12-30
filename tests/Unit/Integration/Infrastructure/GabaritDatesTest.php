<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure;

use App\Integration\Infrastructure\Fixtures\GabaritDates;
use PHPUnit\Framework\TestCase;

final class GabaritDatesTest extends TestCase
{
    public function testLesJetonsSontDesLundisRelatifsALaSemaineDeReference(): void
    {
        $reference = new \DateTimeImmutable('2026-12-30 10:00:00', new \DateTimeZone('Europe/Paris'));

        self::assertSame(
            "a;2026-12-28;2026-10-19;2027-01-04;2027-01-01\n",
            GabaritDates::resoudre("a;{S0};{S-10};{S+1};{S0+4}\n", $reference),
        );
    }

    public function testLeLundiDeReferenceEstCeluiDeLaSemaineQuelQueSoitLeJour(): void
    {
        foreach (['2026-12-28', '2027-01-01', '2027-01-03'] as $jour) {
            self::assertSame('2026-12-28', GabaritDates::resoudre('{S0}', new \DateTimeImmutable($jour . ' 12:00:00', new \DateTimeZone('UTC'))), $jour);
        }
    }

    public function testUnTexteSansJetonResteIntact(): void
    {
        self::assertSame("cle;jour\nT1;2026-01-05\n", GabaritDates::resoudre("cle;jour\nT1;2026-01-05\n", new \DateTimeImmutable('2026-12-30')));
    }
}
