<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain\Ia;

use App\Projet\Domain\Ia\PlafondAppelsIa;
use PHPUnit\Framework\TestCase;

// US-025 CA-5 : vingt appels par jour et par profil.
final class PlafondAppelsIaTest extends TestCase
{
    public function testLeRefusDuPlafondNommeLaLimite(): void
    {
        self::assertStringContainsString('20', PlafondAppelsIa::atteint()->getMessage());
    }
}
