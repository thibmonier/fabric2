<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain;

use App\Shared\Domain\DeriveBudget;
use PHPUnit\Framework\TestCase;

// Story: US-006, US-016 : une seule règle de dérive pour les statistiques et le moteur d'alertes.
final class DeriveBudgetTest extends TestCase
{
    public function testLEcartEstLAtterrissageMoinsLeBudgetRevise(): void
    {
        self::assertSame(750, DeriveBudget::ecart(14250, 13500));
        self::assertSame(-3500, DeriveBudget::ecart(10000, 13500));
    }

    public function testLEcartSeComparaitAuSeuilSansDivision(): void
    {
        // 5 % de 13 500 centièmes = 675 : 675 franchit un seuil de 5,00 % (500 centièmes de %), 674 non.
        self::assertTrue(DeriveBudget::franchit(675, 13500, 500));
        self::assertFalse(DeriveBudget::franchit(674, 13500, 500));
    }
}
