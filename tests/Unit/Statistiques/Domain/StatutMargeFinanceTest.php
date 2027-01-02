<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\StatutMargeFinance;
use PHPUnit\Framework\TestCase;

// Décision du PO du 02/01/2027 : « Critique » reste réservé à la santé du projet ; la colonne Marge de Finance parle de marge.
final class StatutMargeFinanceTest extends TestCase
{
    public function testLesLibellesDeLaMargeNeReprennentPasLesMotsDeLaSanteDuProjet(): void
    {
        $libelles = array_map(static fn(StatutMargeFinance $s): string => $s->libelle(), StatutMargeFinance::cases());

        self::assertSame(['Conforme', 'Sous la marge vendue', 'Très sous la marge vendue'], $libelles);
    }
}
