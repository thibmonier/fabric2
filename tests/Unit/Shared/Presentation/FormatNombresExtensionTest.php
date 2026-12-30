<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Presentation;

use App\Shared\Presentation\FormatNombresExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Revue des maquettes (sprint 5) : une seule fonction de formatage des nombres de jours, sans « ,00 » quand le nombre est entier.
final class FormatNombresExtensionTest extends TestCase
{
    /** @return iterable<string, array{string|int|float, string}> */
    public static function nombres(): iterable
    {
        yield 'entier décimal' => ['100.00', '100'];
        yield 'entier sans décimale' => [320, '320'];
        yield 'milliers' => ['1250.00', '1 250'];
        yield 'demi-journée' => ['5.50', '5,50'];
        yield 'centièmes' => [12.25, '12,25'];
        yield 'négatif entier' => ['-3.00', '−3'];
        yield 'négatif décimal' => ['-3.5', '−3,50'];
    }

    #[DataProvider('nombres')]
    public function testUnNombreDeJoursEntierSAfficheSansDecimales(string|int|float $valeur, string $attendu): void
    {
        self::assertSame($attendu, FormatNombresExtension::jours($valeur));
    }

    public function testLeFiltreEstExposeAuxGabarits(): void
    {
        $noms = array_map(static fn($filtre) => $filtre->getName(), (new FormatNombresExtension())->getFilters());

        self::assertContains('jours', $noms);
    }
}
