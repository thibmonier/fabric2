<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Presentation;

use App\Shared\Presentation\Web\Courbe;
use PHPUnit\Framework\TestCase;

// Colonnes « 8 semaines » : courbe SVG de 80 × 28 sans style en ligne ; sans historique, un tiret (jamais une courbe inventée).
final class CourbeTest extends TestCase
{
    public function testUneCourbeDeHuitPointsMonteVersLeHautQuandLaValeurAugmente(): void
    {
        $courbe = $this->courbe(['100.00', '102.00', '104.00', '106.00', '108.00', '110.00', '112.00', '114.00'], '100.00');

        self::assertTrue($courbe->estTracee());
        self::assertStringStartsWith('M3.0 24.0 L13.3 21.1 ', $courbe->trace());
        self::assertStringEndsWith(' L75.0 4.0', $courbe->trace());
        self::assertSame(['x' => '75.0', 'y' => '4.0'], $courbe->dernierPoint());
        self::assertSame('24.0', $courbe->ordonneeReference());
    }

    public function testLesPointsSansHistoriqueInterrompentLeTraceSansLInventer(): void
    {
        $courbe = $this->courbe([null, null, '100.00', '110.00', null, '120.00', '130.00', '140.00'], null);

        // Deux segments : points 3-4, puis 6-8 ; rien entre les deux.
        self::assertSame(2, substr_count($courbe->trace(), 'M'));
        self::assertSame(3, substr_count($courbe->trace(), 'L'));
        self::assertStringStartsWith('M23.6 24.0 L33.9 ', $courbe->trace());
    }

    public function testMoinsDeDeuxPointsNeFontPasUneCourbe(): void
    {
        self::assertFalse($this->courbe([null, null, null, null, null, null, null, '100.00'], null)->estTracee());
        self::assertFalse($this->courbe([], null)->estTracee());
    }

    public function testUneSerieConstanteResteAMiHauteur(): void
    {
        $courbe = $this->courbe(array_fill(0, 8, '50.00'), null);

        self::assertSame('M3.0 14.0 L13.3 14.0 L23.6 14.0 L33.9 14.0 L44.1 14.0 L54.4 14.0 L64.7 14.0 L75.0 14.0', $courbe->trace());
    }

    /** @param list<?string> $valeurs */
    private function courbe(array $valeurs, ?string $reference): Courbe
    {
        $courbe = new Courbe();
        $courbe->valeurs = $valeurs;
        $courbe->reference = $reference;

        return $courbe;
    }
}
