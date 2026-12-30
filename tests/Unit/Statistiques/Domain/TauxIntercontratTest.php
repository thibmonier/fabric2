<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\NiveauIntercontrat;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SeuilsIntercontrat;
use App\Statistiques\Domain\TauxIntercontrat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-019 : formule du CDC § 10, sans mission ÷ disponibles, et niveaux orange (10 %) et rouge (15 %).
final class TauxIntercontratTest extends TestCase
{
    #[DataProvider('cas')]
    public function testLeTauxEtSonNiveau(int $sansMission, int $disponibles, string $taux, NiveauIntercontrat $niveau): void
    {
        $calcule = TauxIntercontrat::calculer($sansMission, $disponibles);

        self::assertNotNull($calcule);
        self::assertSame($taux, $calcule->pourcentage->enTexte());
        self::assertSame($niveau, $calcule->niveau(new SeuilsIntercontrat(Quantite::depuis('10'), Quantite::depuis('15'))));
    }

    /** @return iterable<string, array{int, int, string, NiveauIntercontrat}> */
    public static function cas(): iterable
    {
        yield 'personne sans mission' => [0, 28, '0.00', NiveauIntercontrat::Normal];
        yield 'sous le seuil orange' => [2, 26, '7.69', NiveauIntercontrat::Normal];
        yield 'juste sous l\'orange' => [9, 100, '9.00', NiveauIntercontrat::Normal];
        yield 'pile à l\'orange' => [10, 100, '10.00', NiveauIntercontrat::Orange];
        yield 'CA-2 : 12 %' => [12, 100, '12.00', NiveauIntercontrat::Orange];
        yield 'juste sous le rouge' => [14, 100, '14.00', NiveauIntercontrat::Orange];
        yield 'pile au rouge' => [15, 100, '15.00', NiveauIntercontrat::Rouge];
        yield 'maquette S7' => [4, 22, '18.18', NiveauIntercontrat::Rouge];
        yield 'tout le monde sans mission' => [5, 5, '100.00', NiveauIntercontrat::Rouge];
    }

    public function testSansPersonneDisponibleIlNYAPasDeTaux(): void
    {
        self::assertNull(TauxIntercontrat::calculer(0, 0));
    }

    public function testUnEffectifNegatifEstRefuse(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        TauxIntercontrat::calculer(-1, 10);
    }

    public function testPlusDeSansMissionQueDeDisponiblesEstRefuse(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        TauxIntercontrat::calculer(11, 10);
    }

    public function testLeSeuilRougeDoitDepasserLOrange(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SeuilsIntercontrat(Quantite::depuis('15'), Quantite::depuis('15'));
    }

    public function testLeSeuilOrangeDoitEtrePositif(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SeuilsIntercontrat(Quantite::zero(), Quantite::depuis('15'));
    }

    public function testLesNiveauxSeDisentEnToutesLettres(): void
    {
        self::assertSame('Normal', NiveauIntercontrat::Normal->libelle());
        self::assertSame('À surveiller', NiveauIntercontrat::Orange->libelle());
        self::assertSame('Critique', NiveauIntercontrat::Rouge->libelle());
    }
}
