<?php

declare(strict_types=1);

namespace App\Tests\Unit\Presentation;

use App\Tests\Support\Presentation\ContrasteWcag;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Revue des maquettes (WCAG 1.4.11) : la bordure « absence » du staffing, repère graphique, tient 3:1 sur la page dans les deux thèmes.
final class ContrasteReperesStaffingTest extends TestCase
{
    /** @return iterable<string, array{bool}> */
    public static function themes(): iterable
    {
        yield 'clair' => [false];
        yield 'sombre' => [true];
    }

    #[DataProvider('themes')]
    public function testLeReperePhareDAbsenceTientTroisPourUnSurLaPage(bool $sombre): void
    {
        $css = (string) file_get_contents(__DIR__ . '/../../../assets/styles/theme.css');
        $bloc = $sombre ? "/:root\\[data-theme='dark'\\]\\s*\\{([^}]*--mark-absence[^}]*)\\}/" : '/:root\s*\{([^}]*--mark-firm[^}]*)\}/';
        preg_match($bloc, $css, $b);
        preg_match('/--mark-absence:\s*(#[0-9A-Fa-f]{6})/', $b[1] ?? '', $m);
        preg_match_all('/--color-(bg|surface):\s*(#[0-9A-Fa-f]{6})/', $css, $fonds, PREG_SET_ORDER);
        $fondsTheme = \array_slice($fonds, $sombre ? 2 : 0, 2);

        self::assertNotEmpty($m, 'Repère d\'absence en couleur directe (mesurable).');
        foreach ($fondsTheme as [, $nom, $hex]) {
            self::assertGreaterThanOrEqual(3.0, ContrasteWcag::rapport($m[1], $hex), "--mark-absence sur --color-$nom");
        }
    }
}
