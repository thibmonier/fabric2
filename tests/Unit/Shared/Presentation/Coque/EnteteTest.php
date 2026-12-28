<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Presentation\Coque;

use App\Shared\Presentation\Web\Coque\Entete;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-029 : l'avatar de l'en-tête porte les initiales du nom affiché.
final class EnteteTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function noms(): iterable
    {
        yield 'prénom et nom' => ['Camille Roux', 'CR'];
        yield 'un seul mot' => ['Administrateur', 'A'];
        yield 'plus de deux mots : les deux premiers' => ['Jean-Pierre de La Tour', 'JD'];
        yield 'minuscules et espaces superflus' => ['  marc   delaunay ', 'MD'];
        yield 'lettre accentuée' => ['Élodie Ngô', 'ÉN'];
    }

    #[DataProvider('noms')]
    public function testLesInitialesViennentDesDeuxPremiersMots(string $nom, string $attendues): void
    {
        $entete = new Entete();
        $entete->nom = $nom;

        self::assertSame($attendues, $entete->initiales());
    }
}
