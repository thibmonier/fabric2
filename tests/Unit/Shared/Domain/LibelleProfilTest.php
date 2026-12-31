<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain;

use App\Shared\Domain\LibelleProfil;
use PHPUnit\Framework\TestCase;

// US-046 : les codes de profil de l'import se lisent en toutes lettres à l'écran.
final class LibelleProfilTest extends TestCase
{
    public function testLesProfilsConnusSeLisentComplets(): void
    {
        self::assertSame('Dév. back', LibelleProfil::de('dev_back'));
        self::assertSame('UX / UI', LibelleProfil::de('ux'));
        self::assertSame('Chef de projet', LibelleProfil::de('chef-de-projet'));
    }

    public function testUnProfilInconnuResteLisible(): void
    {
        self::assertSame('Data engineer', LibelleProfil::de('data_engineer'));
    }
}
