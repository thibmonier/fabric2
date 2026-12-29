<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\Staffing\ConsulterStaffingHandler;
use App\Projet\Domain\AbsenceSemaine;
use App\Projet\Domain\AffectationSemaine;
use App\Projet\Domain\NatureAffectation;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\StaffingEnMemoire;
use PHPUnit\Framework\TestCase;

// US-010 : staffing prévu sur 8 semaines par personne et par profil (CA-1 à CA-3 et CA-5), horloge injectée.
final class StaffingHandlerTest extends TestCase
{
    private StaffingEnMemoire $lecture;
    private ConsulterStaffingHandler $handler;

    protected function setUp(): void
    {
        $this->lecture = new StaffingEnMemoire();
        // Mercredi 20/01/2027 : la fenêtre commence le lundi 18/01 (semaine 3) et finit à la semaine 10 (lundi 08/03).
        $this->handler = new ConsulterStaffingHandler($this->lecture, new HorlogeFixe(new \DateTimeImmutable('2027-01-20T10:00:00+01:00')));
    }

    public function testLaFenetreFaitHuitSemainesDepuisLeLundiDeLaSemaineCourante(): void
    {
        $staffing = ($this->handler)('p1');

        self::assertCount(8, $staffing->semaines);
        self::assertSame('2027-01-18', $staffing->semaines[0]->debut->format('Y-m-d'));
        self::assertSame(3, $staffing->semaines[0]->numero);
        self::assertSame('2027-03-08', $staffing->semaines[7]->debut->format('Y-m-d'));
        self::assertSame(10, $staffing->semaines[7]->numero);
        self::assertSame('2027-01-18', $staffing->debut->format('Y-m-d'));
        self::assertSame('2027-03-08', $staffing->fin->format('Y-m-d'));
    }

    public function testChaquePersonneAUneCelluleParSemaineAvecFermeProvisoireEtAbsence(): void
    {
        $this->affecter('c1', 'Julie Aubin', 'dev_back', '2027-01-18', '5', NatureAffectation::Ferme);
        $this->affecter('c1', 'Julie Aubin', 'dev_back', '2027-01-25', '2.5', NatureAffectation::Provisoire);
        $this->lecture->absences[] = new AbsenceSemaine('c1', new \DateTimeImmutable('2027-02-01'), '5.00');

        $staffing = ($this->handler)('p1');

        self::assertCount(1, $staffing->personnes);
        $julie = $staffing->personnes[0];
        self::assertSame('Julie Aubin', $julie->nom);
        self::assertSame('dev_back', $julie->profil);
        self::assertCount(8, $julie->cellules);
        self::assertSame(['5.00', '0.00', '0.00'], [$julie->cellules[0]->ferme, $julie->cellules[0]->provisoire, $julie->cellules[0]->absence]);
        self::assertSame(['0.00', '2.50', '0.00'], [$julie->cellules[1]->ferme, $julie->cellules[1]->provisoire, $julie->cellules[1]->absence]);
        self::assertSame('5.00', $julie->cellules[2]->absence);
        self::assertTrue($julie->cellules[3]->estVide());
        self::assertFalse($julie->cellules[2]->estVide() && '0.00' === $julie->cellules[2]->absence);
        self::assertSame('7.50', $julie->totalAffecte);
    }

    public function testUneSemaineSansAffectationEstSignalee(): void
    {
        $this->affecter('c1', 'Julie Aubin', 'dev_back', '2027-01-18', '5', NatureAffectation::Ferme);

        $staffing = ($this->handler)('p1');

        self::assertFalse($staffing->semaines[0]->aucuneAffectation());
        self::assertTrue($staffing->semaines[1]->aucuneAffectation());
        self::assertSame('5.00', $staffing->semaines[0]->ferme);
        self::assertSame('0.00', $staffing->semaines[1]->ferme);
    }

    public function testUneSemaineAvecSeulementDuProvisoireNEstPasVide(): void
    {
        $this->affecter('c1', 'Julie Aubin', 'dev_back', '2027-01-18', '2', NatureAffectation::Provisoire);

        self::assertFalse(($this->handler)('p1')->semaines[0]->aucuneAffectation());
    }

    public function testLesProfilsCumulentLesJoursDesPersonnesQuiLesPortent(): void
    {
        $this->affecter('c1', 'Julie Aubin', 'dev_back', '2027-01-18', '5', NatureAffectation::Ferme);
        $this->affecter('c2', 'Paul Guérin', 'dev_back', '2027-01-18', '4', NatureAffectation::Ferme);
        $this->affecter('c2', 'Paul Guérin', 'dev_back', '2027-01-25', '1', NatureAffectation::Provisoire);
        $this->affecter('c3', 'Inès Roche', null, '2027-01-18', '3', NatureAffectation::Ferme);

        $profils = ($this->handler)('p1')->profils;

        self::assertSame(['dev_back', 'Sans profil'], array_map(static fn($p): string => $p->profil, $profils));
        self::assertSame(['9.00', '0.00'], [$profils[0]->cellules[0]->ferme, $profils[0]->cellules[0]->provisoire]);
        self::assertSame(['0.00', '1.00'], [$profils[0]->cellules[1]->ferme, $profils[0]->cellules[1]->provisoire]);
        self::assertSame('10.00', $profils[0]->total);
        self::assertSame('3.00', $profils[1]->total);
    }

    public function testLesAffectationsHorsFenetreSontIgnorees(): void
    {
        $this->affecter('c1', 'Julie Aubin', 'dev_back', '2027-01-11', '5', NatureAffectation::Ferme);
        $this->affecter('c1', 'Julie Aubin', 'dev_back', '2027-03-15', '5', NatureAffectation::Ferme);

        $staffing = ($this->handler)('p1');

        self::assertSame([], $staffing->personnes);
        self::assertTrue($staffing->estVide());
    }

    public function testLesPersonnesSontTrieesParNom(): void
    {
        $this->affecter('c2', 'Paul Guérin', 'dev_back', '2027-01-18', '5', NatureAffectation::Ferme);
        $this->affecter('c1', 'Julie Aubin', 'dev_back', '2027-01-18', '5', NatureAffectation::Ferme);

        self::assertSame(['Julie Aubin', 'Paul Guérin'], array_map(static fn($p): string => $p->nom, ($this->handler)('p1')->personnes));
    }

    public function testLeNombreDeSemainesEstBorne(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ($this->handler)('p1', 13);
    }

    public function testLaNatureSeDitEnToutesLettres(): void
    {
        self::assertSame('Ferme', NatureAffectation::Ferme->libelle());
        self::assertSame('Provisoire', NatureAffectation::Provisoire->libelle());
    }

    private function affecter(string $collaborateur, string $nom, ?string $profil, string $semaine, string $jours, NatureAffectation $nature): void
    {
        $this->lecture->affectations[] = new AffectationSemaine('p1', $collaborateur, $nom, $profil, new \DateTimeImmutable($semaine), $jours, $nature);
    }
}
