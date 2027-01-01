<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain;

use App\Shared\Infrastructure\HorlogeSysteme;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Integration\HorlogeFixe;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Sprint 8, audit technique : le jour civil de Paris vient du port d'horloge, plus de recopies dans les handlers.
final class HorlogeAujourdhuiTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function instants(): iterable
    {
        yield 'minuit passé à Paris, encore la veille en UTC (hiver)' => ['2026-12-31T23:30:00+00:00', '2027-01-01'];
        yield 'minuit passé à Paris, encore la veille en UTC (été)' => ['2026-06-30T22:30:00+00:00', '2026-07-01'];
        yield 'soir à Paris, déjà le lendemain à Tokyo' => ['2026-12-16T23:30:00+01:00', '2026-12-16'];
        yield 'milieu de journée' => ['2026-12-16T10:00:00+01:00', '2026-12-16'];
    }

    #[DataProvider('instants')]
    public function testAujourdhuiEstLeJourCivilDeParisADeMinuit(string $instant, string $attendu): void
    {
        $horloge = new HorlogeFixe(new \DateTimeImmutable($instant));

        $jour = $horloge->aujourdhui();

        self::assertSame($attendu . 'T00:00:00', $jour->format('Y-m-d\TH:i:s'));
    }

    public function testLHorlogeFigeeEtLHorlogeSystemeOffrentLaMemeMethode(): void
    {
        HorlogeFigee::figer('2026-12-31T23:30:00+00:00');

        try {
            self::assertSame('2027-01-01', (new HorlogeFigee())->aujourdhui()->format('Y-m-d'));
        } finally {
            HorlogeFigee::degeler();
        }
        self::assertSame((new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('Y-m-d'), (new HorlogeSysteme())->aujourdhui()->format('Y-m-d'));
    }
}
