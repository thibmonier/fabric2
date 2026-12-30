<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application;

use App\Statistiques\Application\ActiviteQuatreSemaines\ConsulterActiviteHandler;
use App\Statistiques\Domain\NiveauIntercontrat;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Statistiques\ActiviteEnMemoire;
use App\Tests\Support\Statistiques\SeuilsIntercontratEnMemoire;
use PHPUnit\Framework\TestCase;

// US-019 : activité des 4 semaines suivantes. L'horloge fixe est le lundi 28/12/2026 : la fenêtre va du 04/01 au 25/01/2027.
final class ConsulterActiviteHandlerTest extends TestCase
{
    private ActiviteEnMemoire $lecture;

    protected function setUp(): void
    {
        $this->lecture = new ActiviteEnMemoire();
    }

    public function testLaFenetreCommenceLeLundiSuivantEtCompteQuatreSemaines(): void
    {
        $activite = $this->handler()();

        self::assertSame([['2027-01-04', '2027-01-25']], $this->lecture->plages);
        self::assertSame(['2027-01-04', '2027-01-11', '2027-01-18', '2027-01-25'], array_map(static fn($s) => $s->debut->format('Y-m-d'), $activite->semaines));
        self::assertSame([1, 2, 3, 4], array_map(static fn($s) => $s->numero, $activite->semaines));
    }

    public function testChaqueSemaineCompteLesPersonnesParCategorieEtLeTaux(): void
    {
        // Semaine du 04/01 : 6 en ferme, 1 en provisoire, 1 en congés, 2 sans mission → 2 ÷ 9 disponibles.
        foreach (range(1, 6) as $_) {
            $this->lecture->personne('2027-01-04', ferme: '5');
        }
        $this->lecture->personne('2027-01-04', provisoire: '3')->personne('2027-01-04', conges: '5')->personne('2027-01-04')->personne('2027-01-04');

        $semaine = $this->handler()()->semaines[0];

        self::assertSame([6, 1, 1, 2], [$semaine->ferme, $semaine->provisoire, $semaine->conges, $semaine->sansMission]);
        self::assertSame(9, $semaine->disponibles());
        self::assertSame('22.22', $semaine->taux?->pourcentage->enTexte());
        self::assertSame(NiveauIntercontrat::Rouge, $semaine->niveau);
    }

    public function testCA2UnTauxDeDouzePourCentEstOrange(): void
    {
        foreach (range(1, 22) as $_) {
            $this->lecture->personne('2027-01-11', ferme: '5');
        }
        $this->lecture->personne('2027-01-11')->personne('2027-01-11')->personne('2027-01-11');

        $semaine = $this->handler()()->semaines[1];

        self::assertSame('12.00', $semaine->taux?->pourcentage->enTexte());
        self::assertSame(NiveauIntercontrat::Orange, $semaine->niveau);
    }

    public function testUneSemaineSansPersonneDisponibleNAPasDeTauxNiDAlerte(): void
    {
        $this->lecture->personne('2027-01-18', conges: '5');

        $semaine = $this->handler()()->semaines[2];

        self::assertNull($semaine->taux);
        self::assertSame(NiveauIntercontrat::Normal, $semaine->niveau);
        self::assertSame(1, $semaine->conges);
    }

    public function testLesSeuilsViennentDuDepotEtNonDuCode(): void
    {
        foreach (range(1, 9) as $_) {
            $this->lecture->personne('2027-01-04', ferme: '5');
        }
        $this->lecture->personne('2027-01-04');

        self::assertSame(NiveauIntercontrat::Orange, $this->handler(new SeuilsIntercontratEnMemoire('10', '20'))()->semaines[0]->niveau);
        self::assertSame(NiveauIntercontrat::Rouge, $this->handler(new SeuilsIntercontratEnMemoire('5', '10'))()->semaines[0]->niveau);
    }

    public function testLEffectifEstCeluiDesPersonnesFacturablesDeLaPremiereSemaine(): void
    {
        $this->lecture->personne('2027-01-04')->personne('2027-01-04')->personne('2027-01-11')->personne('2027-01-11');

        self::assertSame(2, $this->handler()()->personnes);
    }

    public function testLaMoyenneEstPondereeParLesDisponiblesEtLaSemaineLaPlusExposeeEstCelleDuPlusFortTaux(): void
    {
        // S1 : 1 sans mission sur 10 (10 %) ; S2 : 3 sur 10 (30 %) ; moyenne : 4 ÷ 20 = 20 %.
        foreach ([['2027-01-04', 1], ['2027-01-11', 3]] as [$lundi, $sans]) {
            foreach (range(1, 10 - $sans) as $_) {
                $this->lecture->personne($lundi, ferme: '5');
            }
            foreach (range(1, $sans) as $_) {
                $this->lecture->personne($lundi);
            }
        }

        $activite = $this->handler()();

        self::assertSame('20.00', $activite->moyenne()?->pourcentage->enTexte());
        self::assertSame(NiveauIntercontrat::Rouge, $activite->moyenne()->niveau($activite->seuils));
        self::assertSame(2, $activite->laPlusExposee()?->numero);
        self::assertCount(2, $activite->alertes());
    }

    public function testSansAucunePersonneIlNYAPasDeMoyenneNiDeSemaineExposee(): void
    {
        $activite = $this->handler()();

        self::assertNull($activite->moyenne());
        self::assertNull($activite->laPlusExposee());
        self::assertSame([], $activite->alertes());
        self::assertSame(0, $activite->personnes);
    }

    public function testSansAucuneAffectationSurLaFenetreLeStaffingEstInconnuEtAucunTauxNEstInvente(): void
    {
        // Personne n'est affecté nulle part : le staffing n'est sans doute pas importé, ce n'est pas 100 % d'intercontrat.
        $this->lecture->personne('2027-01-04')->personne('2027-01-04', conges: '5')->personne('2027-01-11');

        $activite = $this->handler()();

        self::assertFalse($activite->staffingConnu());
        self::assertSame([null, null, null, null], array_map(static fn($s) => $s->taux, $activite->semaines));
        self::assertSame([], $activite->alertes());
        self::assertNull($activite->moyenne());
        self::assertSame(2, $activite->semaines[0]->sansMission + $activite->semaines[0]->conges, 'Les effectifs restent dits.');
    }

    public function testUneSeuleAffectationSuffitAConnaitreLeStaffing(): void
    {
        $this->lecture->personne('2027-01-25', provisoire: '1')->personne('2027-01-04');

        $activite = $this->handler()();

        self::assertTrue($activite->staffingConnu());
        self::assertSame('100.00', $activite->semaines[0]->taux?->pourcentage->enTexte());
    }

    public function testLesCongesVontDuMinimumAuMaximumParSemaine(): void
    {
        $this->lecture->personne('2027-01-04', conges: '5')->personne('2027-01-11', conges: '5')->personne('2027-01-11', conges: '5')->personne('2027-01-18');

        $activite = $this->handler()();

        self::assertSame([0, 2], [$activite->congesMinimum(), $activite->congesMaximum()]);
    }

    public function testLeNombreDeSemainesEstBorneDeUnADouze(): void
    {
        self::assertCount(12, $this->handler()(12)->semaines);
        $this->expectException(\InvalidArgumentException::class);

        $this->handler()(13);
    }

    public function testZeroSemaineEstRefuse(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->handler()(0);
    }

    private function handler(?SeuilsIntercontratEnMemoire $seuils = null): ConsulterActiviteHandler
    {
        return new ConsulterActiviteHandler($this->lecture, $seuils ?? new SeuilsIntercontratEnMemoire(), new HorlogeFixe());
    }
}
