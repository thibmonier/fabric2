<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Float;

use App\Integration\Domain\AffectationsFloat;
use App\Integration\Infrastructure\Float\SelecteurAffectationsFloat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-024 : le client réel n'est actif que si le jeton existe ; sinon l'adaptateur simulé.
final class SelecteurAffectationsFloatTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function jetons(): iterable
    {
        yield 'jeton présent' => ['un-jeton', 'reel'];
        yield 'jeton absent' => ['', 'simule'];
        yield 'jeton blanc' => ['   ', 'simule'];
    }

    #[DataProvider('jetons')]
    public function testLeJetonDecideDeLAdaptateur(string $jeton, string $attendu): void
    {
        $reel = $this->port();
        $simule = $this->port();

        $selecteur = new SelecteurAffectationsFloat($reel, $simule, $jeton);
        $selecteur->allocations()->current();

        self::assertSame('reel' === $attendu ? 1 : 0, $reel->appels);
        self::assertSame('simule' === $attendu ? 1 : 0, $simule->appels);
    }

    private function port(): AffectationsFloat
    {
        return new class implements AffectationsFloat {
            public int $appels = 0;

            public function allocations(): iterable
            {
                ++$this->appels;
                yield from [];
            }
        };
    }
}
