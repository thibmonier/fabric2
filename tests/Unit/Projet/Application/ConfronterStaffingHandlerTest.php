<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\Staffing\ConfronterStaffingHandler;
use App\Projet\Domain\AffectationSemaine;
use App\Projet\Domain\ChiffresImportes;
use App\Projet\Domain\NatureAffectation;
use App\Projet\Domain\ResteAFaire;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\ChiffresFixes;
use App\Tests\Support\Projet\ResteAFaireEnMemoire;
use App\Tests\Support\Projet\StaffingEnMemoire;
use PHPUnit\Framework\TestCase;

// US-061 : confronter le staffing (fermes et provisoires, 26 semaines) au reste à faire courant du projet (CA-1 à CA-5), horloge injectée.
final class ConfronterStaffingHandlerTest extends TestCase
{
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';

    private StaffingEnMemoire $lecture;
    private ChiffresFixes $chiffres;
    private ResteAFaireEnMemoire $saisies;

    protected function setUp(): void
    {
        $this->lecture = new StaffingEnMemoire();
        $this->saisies = (new ResteAFaireEnMemoire())->avecLot('lot-1', self::PROJET)->avecLot('lot-2', self::PROJET);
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

    // US-063 CA-2 : Dév. back a 62 j à faire, 40 j fermes et 10 j provisoires : −12 j, non couvert ; le tableau porte une ligne par profil puis le total.
    public function testLaConfrontationParProfilDitLeManquePourLeProfilNonCouvert(): void
    {
        $this->saisir('lot-1', 'dev_back', '62');
        $this->saisir('lot-2', 'qa', '24');
        $this->affecter('2026-12-28', '40', NatureAffectation::Ferme);
        $this->affecter('2027-01-04', '10', NatureAffectation::Provisoire);
        $this->lecture->affectations[] = new AffectationSemaine(self::PROJET, 'c2', 'Marc', 'qa', new \DateTimeImmutable('2027-02-22'), '24', NatureAffectation::Ferme);

        $parProfil = $this->confronter()->parProfil;

        $devBack = $parProfil->ligne('dev_back');
        self::assertSame(['12.00', false], [$devBack?->fin?->manqueTexte(), $devBack?->ecart?->estCouvert()]);
        self::assertSame(['62.00', '22.00', '12.00'], [$devBack?->ecart?->resteAFaireTexte(), $devBack?->ecart?->ecartFermeTexte(), $devBack?->ecart?->ecartAvecProvisoireTexte()]);
        // CA-3 : le cumul du profil atteint le reste à faire la semaine 8, sans « non couvert ».
        self::assertSame('2027-02-22', $parProfil->ligne('qa')?->fin?->semaine?->format('Y-m-d'));
        self::assertTrue($parProfil->ligne('qa')->ecart?->estCouvert());
        self::assertSame(8600, $parProfil->total?->reste);
    }

    // US-063 CA-4 : un lot sans profil reste « non ventilé », aucun profil n'en reçoit une part.
    public function testUnLotSansProfilResteNonVentile(): void
    {
        $this->saisir('lot-1', null, '40');
        $this->affecter('2026-12-28', '10', NatureAffectation::Ferme);

        $parProfil = $this->confronter()->parProfil;

        self::assertSame(4000, $parProfil->nonVentile);
        self::assertSame([null], array_map(static fn($l): ?int => $l->reste, $parProfil->lignes));
    }

    // US-063 CA-5 : profil affecté sans reste à faire : pas de zéro, et le total ne l'inclut pas.
    public function testUnProfilSansResteAFaireEstAbsentDuTotal(): void
    {
        $this->saisir('lot-1', 'qa', '10');
        $this->affecter('2026-12-28', '5', NatureAffectation::Ferme);

        $parProfil = $this->confronter()->parProfil;

        self::assertNull($parProfil->ligne('dev_back')?->reste);
        self::assertSame('10.00', $parProfil->total?->ecart?->resteAFaireTexte());
        self::assertSame('10.00', $parProfil->total->ecart->ecartFermeTexte());
    }

    public function testSansAucuneSaisieLaConfrontationParProfilNAPasDeTotal(): void
    {
        $this->chiffres->chiffres = new ChiffresImportes('98.00', null, null, null);

        self::assertNull($this->confronter()->parProfil->total);
    }

    private function saisir(string $lot, ?string $profil, string $jours): void
    {
        $this->saisies->ajouter(new ResteAFaire($this->saisies->identifiantSuivant(), $lot, $profil, $jours, null, 'camille-cp', new \DateTimeImmutable('2026-12-20T10:00:00+01:00')));
    }

    private function confronter(): \App\Projet\Application\Staffing\ConfrontationStaffing
    {
        // Mardi 29/12/2026 : l'horizon commence le lundi 28/12.
        return (new ConfronterStaffingHandler($this->lecture, $this->chiffres, $this->saisies, new HorlogeFixe(new \DateTimeImmutable('2026-12-29T10:00:00+01:00'))))(self::PROJET);
    }

    private function affecter(string $lundi, string $jours, NatureAffectation $nature): void
    {
        $this->lecture->affectations[] = new AffectationSemaine(self::PROJET, 'c1', 'Julie Aubin', 'dev_back', new \DateTimeImmutable($lundi), $jours, $nature);
    }
}
