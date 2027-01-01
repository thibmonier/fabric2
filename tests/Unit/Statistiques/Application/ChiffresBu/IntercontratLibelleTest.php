<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application\ChiffresBu;

use App\Statistiques\Application\ChiffresBu\Indicateurs\Intercontrat;
use PHPUnit\Framework\TestCase;

// US-053 CA-4 : chaque tuile d'intercontrat nomme sa fenêtre ; celle de la BU est la semaine en cours.
final class IntercontratLibelleTest extends TestCase
{
    public function testLaTuileDeLaBuNommeSaFenetre(): void
    {
        self::assertSame('Intercontrat, semaine en cours', (new Intercontrat())->libelle());
    }
}
