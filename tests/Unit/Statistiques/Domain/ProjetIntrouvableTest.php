<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\ProjetIntrouvable;
use PHPUnit\Framework\TestCase;

final class ProjetIntrouvableTest extends TestCase
{
    public function testLeMessageNommeLeProjet(): void
    {
        self::assertSame('Aucun projet « abc » à calculer.', ProjetIntrouvable::pourId('abc')->getMessage());
    }

    public function testUnIdentifiantTropLongEstTronque(): void
    {
        $message = ProjetIntrouvable::pourId(str_repeat('é', 60))->getMessage();

        self::assertSame('Aucun projet « ' . str_repeat('é', 40) . ' » à calculer.', $message);
    }
}
