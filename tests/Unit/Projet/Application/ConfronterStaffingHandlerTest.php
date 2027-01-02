<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\Staffing\ConfronterStaffingHandler;
use App\Projet\Domain\AffectationSemaine;
use App\Projet\Domain\ChiffresImportes;
use App\Projet\Domain\NatureAffectation;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\ChiffresFixes;
use App\Tests\Support\Projet\StaffingEnMemoire;
use PHPUnit\Framework\TestCase;

// US-061 : confronter le staffing (fermes et provisoires, 26 semaines) au reste à faire courant du projet (CA-1 à CA-5), horloge injectée.
final class ConfronterStaffingHandlerTest extends TestCase
{
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';

    private StaffingEnMemoire $lecture;
    private ChiffresFixes $chiffres;

    protected function setUp(): void
    {
        $this->lecture = new StaffingEnMemoire();
        $this->chiffres = new ChiffresFixes(new ChiffresImportes('98.00', '146.00', '110.50', '135.00'));
    }

    public function testLEcartEstLeResteAFaireMoinsLesJoursAffectesEtNommeLeFermeEtLeProvisoire(): void
    {
        $this->affecter('2026-12-28', '60', NatureAffectation::Ferme);
        $this->affecter('2027-01-04', '40', NatureAffectation::Ferme);
        $this->affecter('2027-01-11', '20', NatureAffectation::Provisoire);

        $confrontation = $this->confronter();

        self::assertNotNull($confrontation->ecart);
        self::assertSame(['146.00', '46.00', '26.00'], [$confrontation->ecart->resteAFaireTexte(), $confrontation->ecart->ecartFermeTexte(), $confrontation->ecart->ecartAvecProvisoireTexte()]);
        self::assertFalse($confrontation->ecart->estCouvert());
    }

    public function testLaFinEstLaSemaineOuLeCumulAtteintLeResteAFaire(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('98.00', '15.00', null, null);
        $this->affecter('2026-12-28', '5', NatureAffectation::Ferme);
        $this->affecter('2027-01-04', '5', NatureAffectation::Ferme);
        $this->affecter('2027-01-11', '5', NatureAffectation::Provisoire);
        $this->affecter('2027-01-18', '5', NatureAffectation::Ferme);

        $confrontation = $this->confronter();

        self::assertNotNull($confrontation->fin);
        self::assertSame('2027-01-11', $confrontation->fin->semaine?->format('Y-m-d'));
        self::assertTrue($confrontation->fin->estCouverte());
    }

    public function testUnStaffingInsuffisantSurLHorizonEstNonCouvertSansDateInventee(): void
    {
        $this->affecter('2026-12-28', '120', NatureAffectation::Ferme);

        $confrontation = $this->confronter();

        self::assertNotNull($confrontation->fin);
        self::assertFalse($confrontation->fin->estCouverte());
        self::assertNull($confrontation->fin->semaine);
        self::assertSame('26.00', $confrontation->fin->manqueTexte());
    }

    public function testSansResteAFaireSaisiAucuneConfrontationEtJamaisZero(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('98.00', null, null, null);
        $this->affecter('2026-12-28', '5', NatureAffectation::Ferme);

        $confrontation = $this->confronter();

        self::assertNull($confrontation->ecart);
        self::assertNull($confrontation->fin);
        self::assertNull($confrontation->ecartSemaines);
    }

    public function testLHorizonVa26SemainesDepuisLeLundiCourantEtIgnoreLePasse(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('0.00', '100.00', null, null);
        $this->affecter('2026-12-21', '10', NatureAffectation::Ferme);
        $this->affecter('2026-12-28', '1', NatureAffectation::Ferme);
        $this->affecter('2027-06-21', '2', NatureAffectation::Ferme);
        $this->affecter('2027-06-28', '4', NatureAffectation::Ferme);

        $confrontation = $this->confronter();

        self::assertSame(['2026-12-28', '2027-06-21'], [$confrontation->debut->format('Y-m-d'), $confrontation->finHorizon->format('Y-m-d')]);
        self::assertSame('97.00', $confrontation->ecart?->ecartFermeTexte());
    }

    public function testLEcartAvecLaFinContractuelleSeMesureEnSemaines(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('0.00', '10.00', null, null);
        $this->affecter('2026-12-28', '5', NatureAffectation::Ferme);
        $this->affecter('2027-01-04', '5', NatureAffectation::Ferme);
        $this->lecture->finsPrevues[self::PROJET] = new \DateTimeImmutable('2026-12-30');

        $confrontation = $this->confronter();

        self::assertSame('2026-12-30', $confrontation->finContractuelle?->format('Y-m-d'));
        self::assertSame(1, $confrontation->ecartSemaines);
    }

    public function testSansFinContractuelleOuSansCouvertureAucunEcartEnSemaines(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('0.00', '10.00', null, null);
        $this->affecter('2026-12-28', '5', NatureAffectation::Ferme);
        $this->lecture->finsPrevues[self::PROJET] = new \DateTimeImmutable('2026-12-30');

        self::assertNull($this->confronter()->ecartSemaines);
        $this->affecter('2027-01-04', '5', NatureAffectation::Ferme);
        unset($this->lecture->finsPrevues[self::PROJET]);
        self::assertNull($this->confronter()->ecartSemaines);
    }

    private function confronter(): \App\Projet\Application\Staffing\ConfrontationStaffing
    {
        // Mardi 29/12/2026 : l'horizon commence le lundi 28/12.
        return (new ConfronterStaffingHandler($this->lecture, $this->chiffres, new HorlogeFixe(new \DateTimeImmutable('2026-12-29T10:00:00+01:00'))))(self::PROJET);
    }

    private function affecter(string $lundi, string $jours, NatureAffectation $nature): void
    {
        $this->lecture->affectations[] = new AffectationSemaine(self::PROJET, 'c1', 'Julie Aubin', 'dev_back', new \DateTimeImmutable($lundi), $jours, $nature);
    }
}
