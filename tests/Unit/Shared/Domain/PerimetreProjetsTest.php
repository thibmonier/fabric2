<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain;

use App\Shared\Domain\PerimetreProjets;
use PHPUnit\Framework\TestCase;

final class PerimetreProjetsTest extends TestCase
{
    public function testTousAutoriseTousLesChefsDeProjet(): void
    {
        $perimetre = PerimetreProjets::tous();

        self::assertTrue($perimetre->autorise('camille-cp'));
        self::assertTrue($perimetre->autorise('alex-cp'));
        self::assertFalse($perimetre->estVide());
        self::assertNull($perimetre->chefProjetCode());
    }

    public function testUnChefDeProjetNAutoriseQueSesProjets(): void
    {
        $perimetre = PerimetreProjets::deChefDeProjet('camille-cp');

        self::assertTrue($perimetre->autorise('camille-cp'));
        self::assertFalse($perimetre->autorise('alex-cp'));
        self::assertFalse($perimetre->estVide());
        self::assertSame('camille-cp', $perimetre->chefProjetCode());
    }

    public function testAucunNAutoriseRienMemePasUnCodeVide(): void
    {
        $perimetre = PerimetreProjets::aucun();

        self::assertFalse($perimetre->autorise('camille-cp'));
        self::assertTrue($perimetre->estVide());
        self::assertNull($perimetre->chefProjetCode());
    }
}
