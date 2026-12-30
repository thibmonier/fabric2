<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\FaitsProjet;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\RegleDeriveBudget;
use App\Projet\Domain\SeuilsRegle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-016 CA-2 : dérive orange à 5 % et rouge à 10 % du budget révisé (tableau du CDC §10).
final class RegleDeriveBudgetTest extends TestCase
{
    /** @return iterable<string, array{?int, ?int, ?NiveauAlerte, ?string}> atterrissage et budget en centièmes de jour */
    public static function cas(): iterable
    {
        yield 'sous le seuil à surveiller' => [33599, 32000, null, null];
        yield 'à 5,00 % exactement : à surveiller' => [33600, 32000, NiveauAlerte::Orange, '5.00'];
        yield '6 % : à surveiller (CA-2)' => [33920, 32000, NiveauAlerte::Orange, '6.00'];
        yield 'juste sous 10 %' => [35199, 32000, NiveauAlerte::Orange, '9.99'];
        yield 'à 10,00 % exactement : critique' => [35200, 32000, NiveauAlerte::Rouge, '10.00'];
        yield '12,5 % : critique (maquette)' => [36000, 32000, NiveauAlerte::Rouge, '12.50'];
        yield 'dérive négative : aucune alerte' => [30000, 32000, null, null];
        yield 'sans atterrissage : rien à comparer' => [null, 32000, null, null];
        yield 'sans budget : rien à comparer' => [36000, null, null, null];
        yield 'budget nul : pas de division par zéro' => [36000, 0, null, null];
    }

    #[DataProvider('cas')]
    public function testLeNiveauSuitLesSeuilsDuCdc(?int $atterrissage, ?int $budget, ?NiveauAlerte $niveau, ?string $valeur): void
    {
        $resultat = (new RegleDeriveBudget())->evaluer(new FaitsProjet(null, $budget, $atterrissage, false, false, 0, null), new SeuilsRegle(500, 1000));

        self::assertSame($niveau, $resultat?->niveau);
        self::assertSame($valeur, $resultat?->valeur);
    }

    public function testLAlerteDitLeSeuilFranchiEtSonUnite(): void
    {
        $resultat = (new RegleDeriveBudget())->evaluer(new FaitsProjet(null, 32000, 36000, false, false, 0, null), new SeuilsRegle(500, 1000));

        self::assertNotNull($resultat);
        self::assertSame('derive_budget', $resultat->regle);
        self::assertSame('10.00', $resultat->seuil);
        self::assertSame('pct', $resultat->unite);
        self::assertSame('Atterrissage à 360.00 j pour 320.00 j de budget révisé.', $resultat->detail);
    }

    public function testUnSeuilModifieEnBaseEstAppliqueSansRedeploiement(): void
    {
        $resultat = (new RegleDeriveBudget())->evaluer(new FaitsProjet(null, 32000, 33000, false, false, 0, null), new SeuilsRegle(300, 800));

        self::assertSame(NiveauAlerte::Orange, $resultat?->niveau);
    }
}
