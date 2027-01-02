<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\Alertes\AccuserAlerte;
use App\Projet\Application\Alertes\AccuserAlerteHandler;
use App\Projet\Application\Alertes\LeverReport;
use App\Projet\Application\Alertes\LeverReportHandler;
use App\Projet\Application\Alertes\ReporterAlerte;
use App\Projet\Application\Alertes\ReporterAlerteHandler;
use App\Projet\Domain\Alerte;
use App\Projet\Domain\AlerteInconnue;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\NiveauAlerte;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\EcheancesEnMemoire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-054 : accuser (CA-1), reporter (CA-2, CA-5) et lever un report ; le droit (CA-6) est celui de ProjetVoter, exigé par l'appelant.
final class AlerteAccuseReportHandlersTest extends TestCase
{
    private const string ID = '0194f1c2-0009-7000-8000-000000000001';

    private EcheancesEnMemoire $base;
    private HorlogeFixe $horloge;

    protected function setUp(): void
    {
        // Mardi 5 janvier 2027, 10:00 à Paris.
        $this->horloge = new HorlogeFixe(new \DateTimeImmutable('2027-01-05T10:00:00+01:00'));
        $this->base = new EcheancesEnMemoire();
        $this->base->ouvrir(new Alerte(self::ID, 'p1', null, 'derive_budget', NiveauAlerte::Orange, new \DateTimeImmutable('2027-01-03T09:00:00+01:00')));
    }

    public function testAccuserEnregistreLAuteurEtLaDateSansFermerLAlerte(): void
    {
        $vue = (new AccuserAlerteHandler($this->base, $this->horloge))(new AccuserAlerte(self::ID, 'camille-cp'));

        self::assertSame('camille-cp', $this->base->alertes[self::ID]->accuse?->par);
        self::assertEquals($this->horloge->maintenant(), $this->base->alertes[self::ID]->accuse->le);
        self::assertSame(self::ID, $vue->id);
        self::assertSame([], $this->base->closes);
    }

    public function testAccuserUneAlerteInconnueOuCloseEstUneErreurMetier(): void
    {
        $this->expectException(AlerteInconnue::class);

        (new AccuserAlerteHandler($this->base, $this->horloge))(new AccuserAlerte('inconnue', 'camille-cp'));
    }

    public function testReporterEnregistreLaDateEtLeNiveauDuJour(): void
    {
        (new ReporterAlerteHandler($this->base, $this->horloge))(new ReporterAlerte(self::ID, '2027-01-12'));

        $report = $this->base->alertes[self::ID]->report;
        self::assertSame(['2027-01-12', NiveauAlerte::Orange], [$report?->jusquAu->format('Y-m-d'), $report?->niveauAuReport]);
    }

    /** @return iterable<string, array{?string, string}> */
    public static function refus(): iterable
    {
        yield 'absente' => [null, 'jusquAu'];
        yield 'vide' => ['', 'jusquAu'];
        yield 'illisible' => ['12/01/2027', 'jusquAu'];
        yield 'date impossible' => ['2027-02-30', 'jusquAu'];
        yield 'passée' => ['2027-01-04', 'jusquAu'];
        yield 'du jour (0 jour)' => ['2027-01-05', 'jusquAu'];
        yield 'à 31 jours' => ['2027-02-05', 'jusquAu'];
    }

    #[DataProvider('refus')]
    public function testUneDateInvalideEstRefuseeAvecUnMessageParChamp(?string $date, string $champ): void
    {
        try {
            (new ReporterAlerteHandler($this->base, $this->horloge))(new ReporterAlerte(self::ID, $date));
            self::fail('La date doit être refusée.');
        } catch (ChampsInvalides $erreur) {
            self::assertSame([$champ], array_keys($erreur->erreurs));
            self::assertNull($this->base->alertes[self::ID]->report);
        }
    }

    public function testUneDateAUnEtUnTrenteJoursEstAcceptee(): void
    {
        $handler = new ReporterAlerteHandler($this->base, $this->horloge);

        $handler(new ReporterAlerte(self::ID, '2027-01-06'));
        $handler(new ReporterAlerte(self::ID, '2027-02-04'));

        self::assertSame('2027-02-04', $this->base->alertes[self::ID]->report?->jusquAu->format('Y-m-d'));
    }

    public function testReporterUneAlerteInconnueEstUneErreurMetier(): void
    {
        $this->expectException(AlerteInconnue::class);

        (new ReporterAlerteHandler($this->base, $this->horloge))(new ReporterAlerte('inconnue', '2027-01-12'));
    }

    public function testLeverLeReportEffaceLeReportEtGardeLAccuse(): void
    {
        $this->base->alertes[self::ID] = $this->base->alertes[self::ID]->accuser('camille-cp', $this->horloge->maintenant())->reporter(new \DateTimeImmutable('2027-01-12'), $this->horloge->maintenant());

        (new LeverReportHandler($this->base))(new LeverReport(self::ID));

        self::assertNull($this->base->alertes[self::ID]->report);
        self::assertSame('camille-cp', $this->base->alertes[self::ID]->accuse?->par);
    }

    public function testLeverLeReportDUneAlerteInconnueEstUneErreurMetier(): void
    {
        $this->expectException(AlerteInconnue::class);

        (new LeverReportHandler($this->base))(new LeverReport('inconnue'));
    }
}
