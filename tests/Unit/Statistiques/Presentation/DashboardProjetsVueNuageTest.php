<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Presentation;

use App\Statistiques\Application\ConsulterDashboardProjets\ColonneProjets;
use App\Statistiques\Application\ConsulterDashboardProjets\DashboardProjets;
use App\Statistiques\Domain\AtterrissageTotal;
use App\Statistiques\Domain\FiltresProjets;
use App\Statistiques\Domain\HorsNuage;
use App\Statistiques\Domain\PointMargeDerive;
use App\Statistiques\Domain\ProjetDashboard;
use App\Statistiques\Domain\ProjetFinance;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\RepartitionSante;
use App\Statistiques\Domain\SanteProjet;
use App\Statistiques\Presentation\Web\DashboardProjetsVue;
use App\Tests\Support\Statistiques\SeuilDeriveEnMemoire;
use PHPUnit\Framework\TestCase;

// US-066 (TASK-497) : la légende du nuage dit combien de projets il place sur le total, et liste les absents avec leur raison.
final class DashboardProjetsVueNuageTest extends TestCase
{
    public function testLaLegendeDitHuitProjetsSurDouzeEtNommeLesQuatreAbsents(): void
    {
        $absents = array_map(static fn(int $i): HorsNuage => new HorsNuage('p' . $i, 'Projet ' . $i, 'marge non calculée'), [1, 2, 3, 4]);
        $vue = $this->vue(8, $absents);

        self::assertSame('8 projets sur 12', $vue->legendeNuage());
        self::assertSame('4 projets sans marge ou sans dérive connue', $vue->absentsDuNuage());
        self::assertCount(4, $vue->horsNuage());
        self::assertSame('Projet 1', $vue->horsNuage()[0]->nom);
    }

    public function testUnSeulProjetAbsentSeDitAuSingulier(): void
    {
        $vue = $this->vue(4, [new HorsNuage('p', 'Seul', 'dérive inconnue')]);

        self::assertSame('4 projets sur 5', $vue->legendeNuage());
        self::assertSame('1 projet sans marge ou sans dérive connue', $vue->absentsDuNuage());
    }

    public function testToutLeMondeDansLeNuageNeDitRienDeDePlus(): void
    {
        $vue = $this->vue(3, []);

        self::assertSame('3 projets sur 3', $vue->legendeNuage());
        self::assertNull($vue->absentsDuNuage());
    }

    /** @param list<HorsNuage> $absents */
    private function vue(int $places, array $absents): DashboardProjetsVue
    {
        $nuage = array_map(fn(int $i): PointMargeDerive => PointMargeDerive::depuis($this->projet('P' . $i)) ?? throw new \LogicException('Point attendu.'), range(1, $places));

        return new DashboardProjetsVue(new DashboardProjets(FiltresProjets::depuis(null, null, null, null), null, RepartitionSante::depuis([]), AtterrissageTotal::depuis([]), null, null, null, (new SeuilDeriveEnMemoire())->seuils(), [], $nuage, $absents, ColonneProjets::Derive, true));
    }

    private function projet(string $nom): ProjetDashboard
    {
        return new ProjetDashboard($nom, $nom, 'Client', 'camille-cp', 'forfait', SanteProjet::SousControle, new ProjetFinance($nom, $nom, 'Client', Quantite::depuis('100000'), Quantite::depuis('100'), Quantite::depuis('60000'), Quantite::zero(), Quantite::depuis('40'), Quantite::depuis('50'), Quantite::depuis('16000'), Quantite::zero(), null), null);
    }
}
