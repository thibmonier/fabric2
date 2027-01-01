<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Domain\Alerte;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\ReportAlerte;
use App\Tests\Support\Projet\BaseAlertes;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-054 : l'accusé et le report sont écrits puis relus avec l'alerte (PostgreSQL réel).
final class DbalAlerteAccuseReportTest extends KernelTestCase
{
    use ResetDatabase;

    private string $projet;
    private string $id;

    protected function setUp(): void
    {
        $connexion = self::getContainer()->get(Connection::class);
        $this->projet = (new BaseProjets($connexion))->creerProjet();
        $this->id = (new BaseAlertes($connexion))->ouvrir($this->projet, 'derive_budget', 'orange', '2027-01-03');
    }

    public function testUneAlerteSansAccuseNiReportLEstRelueSansEux(): void
    {
        $alerte = $this->relue();

        self::assertNull($alerte->accuse);
        self::assertNull($alerte->report);
    }

    public function testAccuserEnregistreLAuteurEtLaDate(): void
    {
        $this->alertes()->accuser($this->id, 'camille-cp', new \DateTimeImmutable('2027-01-05T09:00:00+01:00'));

        $accuse = $this->relue()->accuse;
        self::assertSame('camille-cp', $accuse?->par);
        self::assertSame('2027-01-05T09:00:00+01:00', $accuse->le->setTimezone(new \DateTimeZone('Europe/Paris'))->format(\DATE_ATOM));
    }

    public function testReporterEnregistreLaDateEtLeNiveauDuJour(): void
    {
        $this->alertes()->reporter($this->id, new ReportAlerte(new \DateTimeImmutable('2027-01-12'), NiveauAlerte::Orange));

        $report = $this->relue()->report;
        self::assertSame(['2027-01-12', NiveauAlerte::Orange, null], [$report?->jusquAu->format('Y-m-d'), $report?->niveauAuReport, $report?->leveLe]);
    }

    public function testLeverParAggravationGardeLeReportEtPoseLaDateDeLevee(): void
    {
        $this->alertes()->reporter($this->id, new ReportAlerte(new \DateTimeImmutable('2027-01-12'), NiveauAlerte::Orange));
        $this->alertes()->leverReportParAggravation($this->id, new \DateTimeImmutable('2027-01-06T09:00:00+01:00'));

        $report = $this->relue()->report;
        self::assertSame('2027-01-12', $report?->jusquAu->format('Y-m-d'));
        self::assertNotNull($report->leveLe);
    }

    public function testLeverLeReportEffaceLesTroisColonnes(): void
    {
        $this->alertes()->reporter($this->id, new ReportAlerte(new \DateTimeImmutable('2027-01-12'), NiveauAlerte::Orange));
        $this->alertes()->leverReportParAggravation($this->id, new \DateTimeImmutable('2027-01-06T09:00:00+01:00'));

        $this->alertes()->leverReport($this->id);

        self::assertNull($this->relue()->report);
    }

    public function testReporterDeNouveauApresUneLeveeRepartAZero(): void
    {
        $this->alertes()->reporter($this->id, new ReportAlerte(new \DateTimeImmutable('2027-01-12'), NiveauAlerte::Orange));
        $this->alertes()->leverReportParAggravation($this->id, new \DateTimeImmutable('2027-01-06T09:00:00+01:00'));

        $this->alertes()->reporter($this->id, new ReportAlerte(new \DateTimeImmutable('2027-01-20'), NiveauAlerte::Rouge));

        $report = $this->relue()->report;
        self::assertSame(['2027-01-20', NiveauAlerte::Rouge, null], [$report?->jusquAu->format('Y-m-d'), $report?->niveauAuReport, $report?->leveLe]);
    }

    private function relue(): Alerte
    {
        $alertes = $this->alertes()->ouvertesDuProjet($this->projet);
        self::assertCount(1, $alertes);

        return $alertes[0];
    }

    private function alertes(): AlerteRepository
    {
        /** @var AlerteRepository */
        return self::getContainer()->get('test.' . AlerteRepository::class);
    }
}
