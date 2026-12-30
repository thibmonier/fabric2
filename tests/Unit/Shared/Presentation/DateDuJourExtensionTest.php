<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Presentation;

use App\Shared\Presentation\DateDuJourExtension;
use App\Tests\Support\Integration\HorlogeFixe;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Revue des maquettes : le sous-titre des accueils dit la date du jour et la semaine ISO, à l'heure de Paris, depuis l'horloge injectée.
final class DateDuJourExtensionTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function jours(): iterable
    {
        yield 'maquette' => ['2027-01-18T07:00:00+01:00', 'Lundi 18 janvier 2027 · semaine 3'];
        yield 'premier du mois' => ['2026-12-01T10:00:00+01:00', 'Mardi 1er décembre 2026 · semaine 49'];
        yield 'semaine ISO de fin d\'année' => ['2027-01-01T10:00:00+01:00', 'Vendredi 1er janvier 2027 · semaine 53'];
        yield 'dimanche' => ['2026-12-27T10:00:00+01:00', 'Dimanche 27 décembre 2026 · semaine 52'];
        yield 'jour de Paris et non de l\'instant UTC' => ['2027-01-17T23:30:00+00:00', 'Lundi 18 janvier 2027 · semaine 3'];
        yield 'août' => ['2027-08-02T10:00:00+02:00', 'Lundi 2 août 2027 · semaine 31'];
    }

    #[DataProvider('jours')]
    public function testLaDateDuJourEstEcriteEnFrancaisAvecLaSemaineIso(string $instant, string $attendu): void
    {
        $extension = new DateDuJourExtension(new HorlogeFixe(new \DateTimeImmutable($instant)));

        self::assertSame($attendu, $extension->dateDuJour());
    }

    public function testLaFonctionEstExposeeAuxGabarits(): void
    {
        $extension = new DateDuJourExtension(new HorlogeFixe());

        self::assertSame(['date_du_jour'], array_map(static fn($f) => $f->getName(), $extension->getFunctions()));
    }
}
