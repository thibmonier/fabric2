<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\Alerte;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\EtatReport;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\ReportAlerte;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-054 : accusé de réception et report d'une alerte ; bornes de la date (1 à 30 jours), retour à la date dite (CA-3) et par aggravation (CA-4).
final class AlerteReportTest extends TestCase
{
    private \DateTimeImmutable $maintenant;

    protected function setUp(): void
    {
        // Mardi 5 janvier 2027, 10:00 à Paris.
        $this->maintenant = new \DateTimeImmutable('2027-01-05T10:00:00+01:00');
    }

    /** @return iterable<string, array{string, bool}> */
    public static function bornes(): iterable
    {
        yield 'la veille' => ['2027-01-04', false];
        yield 'aujourd\'hui (0 jour)' => ['2027-01-05', false];
        yield 'demain (1 jour)' => ['2027-01-06', true];
        yield '30 jours' => ['2027-02-04', true];
        yield '31 jours' => ['2027-02-05', false];
    }

    #[DataProvider('bornes')]
    public function testLaDateDeReportDoitEtreDansLesTrenteJoursAVenir(string $date, bool $accepte): void
    {
        if (!$accepte) {
            $this->expectException(ChampsInvalides::class);
        }

        $report = ReportAlerte::pour(new \DateTimeImmutable($date), NiveauAlerte::Orange, $this->maintenant);

        self::assertSame($date, $report->jusquAu->format('Y-m-d'));
        self::assertSame(NiveauAlerte::Orange, $report->niveauAuReport);
        self::assertNull($report->leveLe);
    }

    public function testLeRefusDitLeChampFautif(): void
    {
        try {
            ReportAlerte::pour(new \DateTimeImmutable('2027-01-05'), NiveauAlerte::Orange, $this->maintenant);
            self::fail('Un report au jour même doit être refusé.');
        } catch (ChampsInvalides $erreur) {
            self::assertSame(['jusquAu'], array_keys($erreur->erreurs));
        }
    }

    public function testLeJourEstCeluiDeParisQuandLInstantEstLaVeilleEnUtc(): void
    {
        // 00:30 à Paris le 6 janvier = 23:30 UTC le 5 : « demain » est le 7, le 6 est refusé.
        $apresMinuit = new \DateTimeImmutable('2027-01-06T00:30:00+01:00');

        $this->expectException(ChampsInvalides::class);
        ReportAlerte::pour(new \DateTimeImmutable('2027-01-06'), NiveauAlerte::Orange, $apresMinuit);
    }

    public function testLeReportEstActifJusquALaVeilleDeLaDate(): void
    {
        $report = ReportAlerte::pour(new \DateTimeImmutable('2027-01-12'), NiveauAlerte::Orange, $this->maintenant);

        self::assertTrue($report->actifA(new \DateTimeImmutable('2027-01-11T23:59:00+01:00'), NiveauAlerte::Orange));
        self::assertSame(EtatReport::Actif, $report->etatA(new \DateTimeImmutable('2027-01-11T23:59:00+01:00'), NiveauAlerte::Orange));
    }

    public function testLAlerteRevientALaDateDite(): void
    {
        $report = ReportAlerte::pour(new \DateTimeImmutable('2027-01-12'), NiveauAlerte::Orange, $this->maintenant);
        $lejour = new \DateTimeImmutable('2027-01-12T00:00:00+01:00');

        self::assertFalse($report->actifA($lejour, NiveauAlerte::Orange));
        self::assertSame(EtatReport::Echu, $report->etatA($lejour, NiveauAlerte::Orange));
    }

    public function testUnNiveauPlusGraveQueCeluiDuReportLeLeve(): void
    {
        $report = ReportAlerte::pour(new \DateTimeImmutable('2027-01-20'), NiveauAlerte::Orange, $this->maintenant);

        self::assertFalse($report->actifA($this->maintenant, NiveauAlerte::Rouge));
        self::assertSame(EtatReport::Aggrave, $report->etatA($this->maintenant, NiveauAlerte::Rouge));
    }

    public function testUnReportPoseSurUneAlerteRougeResteActifSiElleResteRouge(): void
    {
        $report = ReportAlerte::pour(new \DateTimeImmutable('2027-01-20'), NiveauAlerte::Rouge, $this->maintenant);

        self::assertTrue($report->actifA($this->maintenant, NiveauAlerte::Rouge));
        self::assertTrue($report->actifA($this->maintenant, NiveauAlerte::Orange));
    }

    public function testUnReportLeveParAggravationNeSeReactivePasSiLeNiveauRedescend(): void
    {
        $report = ReportAlerte::pour(new \DateTimeImmutable('2027-01-20'), NiveauAlerte::Orange, $this->maintenant)->leveeLe($this->maintenant);

        self::assertFalse($report->actifA($this->maintenant, NiveauAlerte::Orange));
        self::assertSame(EtatReport::Aggrave, $report->etatA($this->maintenant, NiveauAlerte::Orange));
    }

    public function testAccuserConserveLAlerteEtLePremierAccuse(): void
    {
        $alerte = $this->alerte()->accuser('camille-cp', $this->maintenant)->accuser('alex-cp', $this->maintenant->modify('+1 day'));

        self::assertSame('camille-cp', $alerte->accuse?->par);
        self::assertEquals($this->maintenant, $alerte->accuse->le);
        self::assertSame('derive_budget', $alerte->regle);
    }

    public function testReporterUneAlerteRetientSonNiveauDuJour(): void
    {
        $alerte = $this->alerte(NiveauAlerte::Rouge)->reporter(new \DateTimeImmutable('2027-01-12'), $this->maintenant);

        self::assertSame(NiveauAlerte::Rouge, $alerte->report?->niveauAuReport);
        self::assertTrue($alerte->reportActifA($this->maintenant));
    }

    public function testUneAlerteSansReportNEstJamaisReportee(): void
    {
        self::assertFalse($this->alerte()->reportActifA($this->maintenant));
    }

    public function testUneAggravationLeveLeReportDeLAlerte(): void
    {
        $alerte = $this->alerte()->reporter(new \DateTimeImmutable('2027-01-20'), $this->maintenant);

        self::assertTrue($alerte->reportAAggraver(NiveauAlerte::Rouge));
        self::assertFalse($alerte->reportAAggraver(NiveauAlerte::Orange));
        self::assertFalse($this->alerte()->reportAAggraver(NiveauAlerte::Rouge));
    }

    public function testUnReportDejaLeveNeSeLevePasDeuxFois(): void
    {
        $alerte = $this->alerte()->reporter(new \DateTimeImmutable('2027-01-20'), $this->maintenant);
        $levee = $alerte->avecReportLeve($this->maintenant);

        self::assertFalse($levee->reportAAggraver(NiveauAlerte::Rouge));
        self::assertEquals($this->maintenant, $levee->report?->leveLe);
    }

    public function testLOrdreDesNiveauxEstOrangePuisRouge(): void
    {
        self::assertTrue(NiveauAlerte::Rouge->depasse(NiveauAlerte::Orange));
        self::assertFalse(NiveauAlerte::Orange->depasse(NiveauAlerte::Orange));
        self::assertFalse(NiveauAlerte::Orange->depasse(NiveauAlerte::Rouge));
    }

    private function alerte(NiveauAlerte $niveau = NiveauAlerte::Orange): Alerte
    {
        return new Alerte('a1', 'p1', null, 'derive_budget', $niveau, new \DateTimeImmutable('2027-01-03T09:00:00+01:00'));
    }
}
