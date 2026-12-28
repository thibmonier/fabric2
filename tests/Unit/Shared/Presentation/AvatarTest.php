<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Presentation;

use App\Shared\Presentation\Web\Avatar;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-029, US-036, US-037 : l'avatar (en-tête, connexion, Mon compte) porte les initiales du nom affiché.
final class AvatarTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function noms(): iterable
    {
        yield 'prénom et nom' => ['Camille Roux', 'CR'];
        yield 'un seul mot' => ['Administrateur', 'A'];
        yield 'plus de deux mots : les deux premiers' => ['Jean-Pierre de La Tour', 'JD'];
        yield 'minuscules et espaces superflus' => ['  marc   delaunay ', 'MD'];
        yield 'lettre accentuée' => ['Élodie Ngô', 'ÉN'];
        yield 'nom vide' => ['   ', ''];
    }

    #[DataProvider('noms')]
    public function testLesInitialesViennentDesDeuxPremiersMots(string $nom, string $attendues): void
    {
        $avatar = new Avatar();
        $avatar->nom = $nom;

        self::assertSame($attendues, $avatar->initiales());
    }

    public function testLAvatarEstDecoratifEtPorteLaTailleDemandee(): void
    {
        $avatar = new Avatar();

        self::assertSame(36, $avatar->taille);
        self::assertSame('avatar--36', $avatar->classeDeTaille());
    }
}
