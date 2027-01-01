<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\PointHebdoNouveau\PointHebdoNouveau;
use App\Projet\Application\PointHebdoNouveau\PointHebdoNouveauHandler;
use App\Projet\Domain\Risque;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\ChiffresFixes;
use App\Tests\Support\Projet\JalonsEnMemoire;
use App\Tests\Support\Projet\PointsHebdoEnMemoire;
use App\Tests\Support\Projet\RisquesEnMemoire;
use App\Tests\Support\Projet\StatutCalculeDepuisChiffres;
use PHPUnit\Framework\TestCase;

// US-060 CA-4 et CA-5 : les actions de risque échues viennent en tête du point, les plus anciennes d'abord, un risque clos n'y figure plus.
final class PointHebdoRisquesEchusTest extends TestCase
{
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';
    private const string AUTRE = '0194f1c2-0001-7000-8000-000000000002';

    private RisquesEnMemoire $risques;

    protected function setUp(): void
    {
        $this->risques = new RisquesEnMemoire();
    }

    public function testLesActionsEchuesSontListeesLesPlusAnciennesDAbord(): void
    {
        $this->risque(self::PROJET, 'Récent', '02/01/2027');
        $this->risque(self::PROJET, 'Ancien', '28/12/2026');
        $this->risque(self::PROJET, 'À venir', '29/01/2027');

        $echus = $this->nouveau()->risquesEchus;

        self::assertSame(['Ancien', 'Récent'], array_map(static fn($s): string => $s->risque->libelle, $echus));
        self::assertSame([7, 2], array_map(static fn($s): ?int => $s->joursDeRetard, $echus));
    }

    public function testUnRisqueCloOuDUnAutreProjetNeFigurePas(): void
    {
        $this->risque(self::PROJET, 'Clos', '28/12/2026', clos: true);
        $this->risque(self::AUTRE, 'Ailleurs', '28/12/2026');

        self::assertSame([], $this->nouveau()->risquesEchus);
    }

    public function testUneActionEcheeAujourdHuiNEstPasEncoreEchue(): void
    {
        $this->risque(self::PROJET, 'Aujourd\'hui', '04/01/2027');

        self::assertSame([], $this->nouveau()->risquesEchus);
    }

    private function nouveau(): \App\Projet\Application\PointHebdoNouveau\PointHebdoPreRempli
    {
        $chiffres = new ChiffresFixes();

        return (new PointHebdoNouveauHandler(new PointsHebdoEnMemoire(), $chiffres, new HorlogeFixe(new \DateTimeImmutable('2027-01-04T10:00:00+01:00')), new JalonsEnMemoire(), new StatutCalculeDepuisChiffres($chiffres), $this->risques))(new PointHebdoNouveau(self::PROJET));
    }

    private function risque(string $projet, string $libelle, string $echeance, bool $clos = false): void
    {
        $risque = Risque::declarer($this->risques->identifiantSuivant(), $projet, $libelle, 'moyenne', 'Agir', 'Camille', $echeance, 'camille-cp', new \DateTimeImmutable('2026-12-20T09:00:00+01:00'));
        $this->risques->ajouter($clos ? $risque->clore(new \DateTimeImmutable('2026-12-30T09:00:00+01:00')) : $risque);
    }
}
