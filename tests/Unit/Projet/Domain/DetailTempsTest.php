<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\DecoupageTemps;
use App\Projet\Domain\DetailTemps;
use App\Projet\Domain\LigneTemps;
use App\Projet\Domain\NonSaisi;
use PHPUnit\Framework\TestCase;

// US-062 : regrouper les temps par personne, profil ou lot, avec les totaux ; absent = null, jamais zéro (CA-1 à CA-4).
final class DetailTempsTest extends TestCase
{
    public function testParPersonneUneLigneParPersonneUneColonneParSemaineEtLesTotaux(): void
    {
        $detail = DetailTemps::regrouper(DecoupageTemps::Personne, $this->semaines(3), [
            $this->temps('c1', 'Julie Aubin', 'dev_back', 'Lot A', 0, 500),
            $this->temps('c1', 'Julie Aubin', 'dev_back', 'Lot B', 0, 150),
            $this->temps('c1', 'Julie Aubin', 'dev_back', 'Lot A', 2, 300),
            $this->temps('c2', 'Paul Bernard', 'qa', 'Lot A', 1, 250),
        ], []);

        self::assertSame(['Julie Aubin', 'Paul Bernard'], array_map(static fn($l): string => $l->libelle, $detail->lignes));
        self::assertSame([650, null, 300], array_map(static fn($c): ?int => $c->jours, $detail->lignes[0]->cellules));
        self::assertSame([950, 250], [$detail->lignes[0]->total, $detail->lignes[1]->total]);
        self::assertSame([650, 250, 300], $detail->totauxSemaines);
        self::assertSame(1200, $detail->totalGeneral);
        self::assertFalse($detail->estVide());
    }

    public function testLeTotalGeneralNeDependPasDuDecoupage(): void
    {
        $temps = [
            $this->temps('c1', 'Julie Aubin', 'dev_back', 'Lot A', 0, 500),
            $this->temps('c2', 'Paul Bernard', 'qa', 'Lot B', 1, 250),
            $this->temps('c3', 'Anne Caron', null, null, 1, 75),
        ];

        $totaux = array_map(static fn(DecoupageTemps $d): ?int => DetailTemps::regrouper($d, self::semaines(2), $temps, [])->totalGeneral, DecoupageTemps::cases());

        self::assertSame([825, 825, 825], $totaux);
    }

    public function testParProfilEtParLotLesAbsentsSontRegroupesEnDernier(): void
    {
        $temps = [
            $this->temps('c1', 'Julie Aubin', 'dev_back', 'Lot A', 0, 500),
            $this->temps('c3', 'Anne Caron', null, null, 0, 75),
            $this->temps('c2', 'Paul Bernard', 'qa', 'Lot B', 0, 250),
        ];

        $profils = DetailTemps::regrouper(DecoupageTemps::Profil, self::semaines(1), $temps, []);
        $lots = DetailTemps::regrouper(DecoupageTemps::Lot, self::semaines(1), $temps, []);

        self::assertSame(['dev_back', 'qa', 'Sans profil'], array_map(static fn($l): string => $l->libelle, $profils->lignes));
        self::assertSame(['Lot A', 'Lot B', 'Sans lot'], array_map(static fn($l): string => $l->libelle, $lots->lignes));
    }

    public function testUneCelluleSansTempsEstNulleEtPasZero(): void
    {
        $detail = DetailTemps::regrouper(DecoupageTemps::Personne, self::semaines(2), [$this->temps('c1', 'Julie Aubin', null, null, 0, 0)], []);

        self::assertSame(0, $detail->lignes[0]->cellules[0]->jours, 'Un temps saisi à zéro reste un zéro saisi.');
        self::assertNull($detail->lignes[0]->cellules[1]->jours);
        self::assertNull($detail->totauxSemaines[1]);
    }

    public function testSansAucunTempsLeDetailEstVideEtSansTotal(): void
    {
        $detail = DetailTemps::regrouper(DecoupageTemps::Personne, self::semaines(2), [], []);

        self::assertTrue($detail->estVide());
        self::assertNull($detail->totalGeneral);
        self::assertSame([], $detail->lignes);
        self::assertSame([null, null], $detail->totauxSemaines);
    }

    public function testLesTempsHorsDesSemainesDemandeesSontIgnores(): void
    {
        $detail = DetailTemps::regrouper(DecoupageTemps::Personne, self::semaines(1), [$this->temps('c1', 'Julie Aubin', null, null, 0, 100), $this->temps('c1', 'Julie Aubin', null, null, 5, 900)], []);

        self::assertSame(100, $detail->totalGeneral);
    }

    public function testLesNonSaisisSontSignalesSurLaCelluleDeLaPersonneMemeSansAucunTemps(): void
    {
        $detail = DetailTemps::regrouper(DecoupageTemps::Personne, self::semaines(2), [$this->temps('c2', 'Paul Bernard', 'qa', 'Lot A', 0, 500)], [
            new NonSaisi('c1', 'Julie Aubin', 'dev_back', self::semaines(2)[1], 300),
            new NonSaisi('c2', 'Paul Bernard', 'qa', self::semaines(2)[1], 100),
        ]);

        self::assertSame(['Julie Aubin', 'Paul Bernard'], array_map(static fn($l): string => $l->libelle, $detail->lignes));
        $julie = $detail->lignes[0];
        self::assertSame([null, null], [$julie->cellules[0]->nonSaisis, $julie->cellules[0]->jours]);
        self::assertSame([300, null], [$julie->cellules[1]->nonSaisis, $julie->cellules[1]->jours]);
        self::assertNull($julie->total);
        self::assertSame([0, 2], $detail->signalements);
    }

    public function testParProfilLesNonSaisisSeCumulentEtParLotIlsNeSontQueComptes(): void
    {
        $nonSaisis = [new NonSaisi('c1', 'Julie Aubin', 'dev_back', self::semaines(1)[0], 300), new NonSaisi('c4', 'Luc Morel', 'dev_back', self::semaines(1)[0], 200)];
        $temps = [$this->temps('c1', 'Julie Aubin', 'dev_back', 'Lot A', 0, 500)];

        $profils = DetailTemps::regrouper(DecoupageTemps::Profil, self::semaines(1), $temps, $nonSaisis);
        $lots = DetailTemps::regrouper(DecoupageTemps::Lot, self::semaines(1), $temps, $nonSaisis);

        self::assertSame(500, $profils->lignes[0]->cellules[0]->nonSaisis);
        self::assertNull($lots->lignes[0]->cellules[0]->nonSaisis);
        self::assertSame([2], $lots->signalements);
    }

    public function testUnePersonneNonSaisieSurPlusieursLignesNeCompteQuUnSignalement(): void
    {
        $detail = DetailTemps::regrouper(DecoupageTemps::Personne, self::semaines(1), [], [new NonSaisi('c1', 'Julie Aubin', 'dev_back', self::semaines(1)[0], 300)]);

        self::assertSame([1], $detail->signalements);
        self::assertTrue($detail->estVide());
    }

    public function testLeDecoupageSeLitDansUneListeFermee(): void
    {
        self::assertSame(DecoupageTemps::Profil, DecoupageTemps::depuis('profil'));
        self::assertNull(DecoupageTemps::depuis('projet'));
        self::assertNull(DecoupageTemps::depuis(''));
    }

    /** @return list<\DateTimeImmutable> lundis consécutifs à partir du 21/12/2026 */
    private static function semaines(int $nombre): array
    {
        return array_map(static fn(int $rang): \DateTimeImmutable => (new \DateTimeImmutable('2026-12-21'))->modify(\sprintf('+%d weeks', $rang)), range(0, $nombre - 1));
    }

    private function temps(string $id, string $nom, ?string $profil, ?string $lot, int $semaine, int $jours): LigneTemps
    {
        return new LigneTemps($id, $nom, $profil, $lot, (new \DateTimeImmutable('2026-12-21'))->modify(\sprintf('+%d weeks', $semaine)), $jours);
    }
}
