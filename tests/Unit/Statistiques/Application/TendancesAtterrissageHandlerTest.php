<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application;

use App\Statistiques\Application\TendancesAtterrissageHandler;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Statistiques\TendancesEnMemoire;
use PHPUnit\Framework\TestCase;

// Revue des maquettes : la colonne « 8 semaines » montre l'atterrissage de chaque fin de semaine ; rien n'est inventé quand l'historique manque.
final class TendancesAtterrissageHandlerTest extends TestCase
{
    private TendancesEnMemoire $lecture;

    protected function setUp(): void
    {
        $this->lecture = new TendancesEnMemoire();
    }

    public function testLesHuitPointsSontLesSeptDimanchesPrecedentsPuisAujourdhui(): void
    {
        // Lundi 28/12/2026.
        (new TendancesAtterrissageHandler($this->lecture, new HorlogeFixe(new \DateTimeImmutable('2026-12-28T10:00:00+01:00'))))(['p1']);

        self::assertSame(
            ['2026-11-15', '2026-11-22', '2026-11-29', '2026-12-06', '2026-12-13', '2026-12-20', '2026-12-27', '2026-12-28'],
            array_map(static fn(\DateTimeImmutable $jour): string => $jour->format('Y-m-d'), $this->lecture->jourDemandes),
        );
    }

    public function testLeJourEstCeluiDeParisEtNonCeluiDeLInstantUtc(): void
    {
        // Dimanche 27/12 à 23:30 UTC = lundi 28/12 à 00:30 à Paris.
        (new TendancesAtterrissageHandler($this->lecture, new HorlogeFixe(new \DateTimeImmutable('2026-12-27T23:30:00+00:00'))))(['p1']);

        self::assertSame('2026-12-28', $this->lecture->jourDemandes[7]->format('Y-m-d'));
    }

    public function testUneSerieParProjetAvecUnTiretNulLaOuLHistoriqueManque(): void
    {
        $this->lecture->avec('p1', '2026-12-20', '100')->avec('p1', '2026-12-27', '104.5')->avec('p1', '2026-12-28', '105');
        $tendances = (new TendancesAtterrissageHandler($this->lecture, new HorlogeFixe(new \DateTimeImmutable('2026-12-28T10:00:00+01:00'))))(['p1', 'p2']);

        self::assertSame([null, null, null, null, null, '100.00', '104.50', '105.00'], $tendances['p1']);
        self::assertSame(array_fill(0, 8, null), $tendances['p2']);
    }
}
