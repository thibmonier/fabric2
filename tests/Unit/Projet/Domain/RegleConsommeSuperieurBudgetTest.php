<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\FaitsProjet;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\RegleConsommeSuperieurBudget;
use App\Projet\Domain\SeuilsRegle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-016 CA-1 : consommé strictement supérieur au budget révisé = rouge, sans condition de saisie.
final class RegleConsommeSuperieurBudgetTest extends TestCase
{
    /** @return iterable<string, array{?int, ?int, bool}> */
    public static function cas(): iterable
    {
        yield 'consommé au-dessus du budget' => [32001, 32000, true];
        yield 'consommé égal au budget : pas critique' => [32000, 32000, false];
        yield 'consommé sous le budget' => [10000, 32000, false];
        yield 'sans budget : rien à comparer' => [10000, null, false];
        yield 'sans consommé' => [null, 32000, false];
    }

    #[DataProvider('cas')]
    public function testLeRougeVientDuSeulDepassement(?int $consomme, ?int $budget, bool $rouge): void
    {
        $resultat = (new RegleConsommeSuperieurBudget())->evaluer(new FaitsProjet($consomme, $budget, null, false, false, 0, null), new SeuilsRegle(null, null));

        self::assertSame($rouge ? NiveauAlerte::Rouge : null, $resultat?->niveau);
    }

    public function testLAlerteDitLeConsommeEtLeBudget(): void
    {
        $resultat = (new RegleConsommeSuperieurBudget())->evaluer(new FaitsProjet(32150, 32000, null, false, false, 0, null), new SeuilsRegle(null, null));

        self::assertNotNull($resultat);
        self::assertSame('consomme_superieur_budget', $resultat->regle);
        self::assertSame('321.50', $resultat->valeur);
        self::assertSame('320.00', $resultat->seuil);
        self::assertSame('jours', $resultat->unite);
    }
}
