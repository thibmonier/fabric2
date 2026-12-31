<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Float;

use App\Integration\Infrastructure\Float\ModeFloatEnvironnement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-043 : le client réel exige le jeton ET FLOAT_ACTIF=1 (décision du PO du 31/12 : le jeton de demo n'est pas encore valide).
final class ModeFloatEnvironnementTest extends TestCase
{
    /** @return iterable<string, array{string, string, bool}> */
    public static function combinaisons(): iterable
    {
        yield 'jeton et activation' => ['un-jeton', '1', true];
        yield 'jeton sans activation' => ['un-jeton', '', false];
        yield 'jeton et activation à 0' => ['un-jeton', '0', false];
        yield 'jeton et activation textuelle' => ['un-jeton', 'true', false];
        yield 'activation sans jeton' => ['', '1', false];
        yield 'jeton blanc' => ['   ', '1', false];
        yield 'rien' => ['', '', false];
    }

    #[DataProvider('combinaisons')]
    public function testLeReelExigeLeJetonEtLActivation(string $jeton, string $actif, bool $attendu): void
    {
        self::assertSame($attendu, (new ModeFloatEnvironnement($jeton, $actif))->estReel());
    }
}
