<?php

declare(strict_types=1);

namespace App\Tests\Unit\Presentation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-030 CA-1 : le texte des composants (badge, KPI, bandeau, tableau) tient 4,5:1 sur son fond dans les deux thèmes.
// Calcul WCAG sur les jetons de theme.css ; Tools/axe-audit.mjs confirme dans le navigateur.
final class ContrasteThemeTest extends TestCase
{
    /** @return iterable<string, array{string, string, string}> */
    public static function paires(): iterable
    {
        $paires = [
            ['--color-critical', '--color-critical-soft'],
            ['--color-warning', '--color-warning-soft'],
            ['--color-good', '--color-good-soft'],
            ['--color-text', '--color-surface'],
            ['--color-text-muted', '--color-surface'],
            ['--color-text', '--color-good-soft'],
            ['--color-accent-text', '--color-surface'],
            ['--color-nav-text', '--color-nav'],
        ];
        foreach (['clair', 'sombre'] as $theme) {
            foreach ($paires as [$texte, $fond]) {
                yield "$theme $texte sur $fond" => [$theme, $texte, $fond];
            }
        }
    }

    #[DataProvider('paires')]
    public function testLeContrasteEstAuMoinsDe4Virgule5(string $theme, string $texte, string $fond): void
    {
        $jetons = $this->jetons('sombre' === $theme);

        self::assertGreaterThanOrEqual(4.5, self::contraste($jetons[$texte], $jetons[$fond]), "$texte sur $fond ($theme)");
    }

    /** @return array<string, string> */
    private function jetons(bool $sombre): array
    {
        $css = (string) file_get_contents(__DIR__ . '/../../../assets/styles/theme.css');
        preg_match('/:root\s*\{(.*?)\n\}/s', $css, $clair);
        $jetons = self::lire($clair[1] ?? '');
        if ($sombre) {
            preg_match("/:root\\[data-theme='dark'\\]\\s*\\{(.*?)\\n\\}/s", $css, $s);
            $jetons = [...$jetons, ...self::lire($s[1] ?? '')];
        }

        return $jetons;
    }

    /** @return array<string, string> */
    private static function lire(string $bloc): array
    {
        preg_match_all('/(--[a-z-]+):\s*(#[0-9A-Fa-f]{6})/', $bloc, $m, PREG_SET_ORDER);

        return array_column($m, 2, 1);
    }

    private static function contraste(string $a, string $b): float
    {
        [$l1, $l2] = [self::luminance($a), self::luminance($b)];

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    private static function luminance(string $hex): float
    {
        $canaux = array_map(static function (string $c): float {
            $v = hexdec($c) / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $canaux[0] + 0.7152 * $canaux[1] + 0.0722 * $canaux[2];
    }
}
