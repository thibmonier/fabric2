<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\FinResultante;
use App\Projet\Domain\SemaineAffectee;
use PHPUnit\Framework\TestCase;

// US-061 : la date de fin est la semaine où le cumul ferme + provisoire atteint le reste à faire, sinon « non couvert » sans extrapolation (CA-2, CA-3).
final class FinResultanteTest extends TestCase
{
    public function testLaFinEstLaSemaineOuLeCumulAtteintLeResteAFaire(): void
    {
        $fin = FinResultante::calculer(1000, $this->semaines([400, 400, 400, 400]));

        self::assertTrue($fin->estCouverte());
        self::assertSame('2027-01-18', $fin->semaine?->format('Y-m-d'));
        self::assertNull($fin->manque);
    }

    public function testLeCumulExactAtteintLeResteAFaireCetteSemaineLa(): void
    {
        $fin = FinResultante::calculer(800, $this->semaines([400, 400, 400]));

        self::assertSame('2027-01-11', $fin->semaine?->format('Y-m-d'));
    }

    public function testJusteInsuffisantEstNonCouvertAvecLeManquant(): void
    {
        $fin = FinResultante::calculer(801, $this->semaines([400, 400]));

        self::assertFalse($fin->estCouverte());
        self::assertNull($fin->semaine);
        self::assertSame('0.01', $fin->manqueTexte());
    }

    public function testLeProvisoireCompteAvecLeFerme(): void
    {
        $fin = FinResultante::calculer(800, [new SemaineAffectee(new \DateTimeImmutable('2027-01-04'), 300, 100), new SemaineAffectee(new \DateTimeImmutable('2027-01-11'), 200, 200)]);

        self::assertSame('2027-01-11', $fin->semaine?->format('Y-m-d'));
    }

    public function testSansAffectationLeProjetEstNonCouvertDeToutLeResteAFaire(): void
    {
        $fin = FinResultante::calculer(2600, []);

        self::assertFalse($fin->estCouverte());
        self::assertSame('26.00', $fin->manqueTexte());
    }

    public function testUnResteAFaireNulEstDejaAtteintLaPremiereSemaine(): void
    {
        $fin = FinResultante::calculer(0, $this->semaines([0, 400]));

        self::assertSame('2027-01-04', $fin->semaine?->format('Y-m-d'));
    }

    public function testUnResteAFaireNulSansSemaineNInventeAucuneDate(): void
    {
        $fin = FinResultante::calculer(0, []);

        self::assertTrue($fin->estCouverte());
        self::assertNull($fin->semaine);
    }

    public function testLesSemainesSansAffectationNeFontPasAvancerLeCumul(): void
    {
        $fin = FinResultante::calculer(500, $this->semaines([0, 0, 300, 0, 200]));

        self::assertSame('2027-02-01', $fin->semaine?->format('Y-m-d'));
    }

    public function testLOrdreDesSemainesFourniesNImportePas(): void
    {
        $semaines = array_reverse($this->semaines([400, 400, 400]));

        self::assertSame('2027-01-11', FinResultante::calculer(800, $semaines)->semaine?->format('Y-m-d'));
    }

    public function testLEcartAvecLaFinContractuelleSeMesureEnSemainesDeLundiALundi(): void
    {
        $fin = FinResultante::calculer(800, $this->semaines([400, 400]));

        self::assertSame(2, $fin->ecartEnSemainesAvec(new \DateTimeImmutable('2026-12-30')));
        self::assertSame(-1, $fin->ecartEnSemainesAvec(new \DateTimeImmutable('2027-01-20')));
        self::assertSame(0, $fin->ecartEnSemainesAvec(new \DateTimeImmutable('2027-01-15')));
        self::assertNull(FinResultante::calculer(900, $this->semaines([400, 400]))->ecartEnSemainesAvec(new \DateTimeImmutable('2027-01-20')));
    }

    /**
     * @param list<int> $jours ferme de chaque semaine, à partir du lundi 04/01/2027
     *
     * @return list<SemaineAffectee>
     */
    private function semaines(array $jours): array
    {
        $semaines = [];
        foreach ($jours as $rang => $ferme) {
            $semaines[] = new SemaineAffectee((new \DateTimeImmutable('2027-01-04'))->modify(\sprintf('+%d weeks', $rang)), $ferme, 0);
        }

        return $semaines;
    }
}
