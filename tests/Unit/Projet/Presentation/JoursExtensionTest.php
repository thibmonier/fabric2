<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Presentation;

use App\Projet\Presentation\Web\JoursExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Revue des maquettes (sprint 5) : une seule fonction de formatage des nombres de jours, sans « ,00 » quand le nombre est entier.
final class JoursExtensionTest extends TestCase
{
    /** @return iterable<string, array{string|int|float, string}> */
    public static function nombres(): iterable
    {
        yield 'entier décimal' => ['100.00', '100'];
        yield 'entier sans décimale' => ['100', '100'];
        yield 'entier numérique' => [320, '320'];
        yield 'zéro' => ['0.00', '0'];
        yield 'milliers' => ['1250.00', '1 250'];
        yield 'demi-journée' => ['5.50', '5,5'];
        yield 'centièmes' => [12.25, '12,25'];
        yield 'négatif entier' => ['-3.00', '−3'];
        yield 'négatif décimal' => ['-3.5', '−3,5'];
    }

    #[DataProvider('nombres')]
    public function testUnNombreDeJoursEntierSAfficheSansDecimales(string|int|float $valeur, string $attendu): void
    {
        self::assertSame($attendu, JoursExtension::afficher($valeur));
    }
}
