<?php

declare(strict_types=1);

namespace App\Tests\Support\Presentation;

/** Contraste WCAG 2.x entre deux couleurs #RRGGBB, et jetons --nom: #RRGGBB de theme.css (graphiques clairs ou sombres). */
final class ContrasteWcag
{
    public static function rapport(string $a, string $b): float
    {
        [$l1, $l2] = [self::luminance($a), self::luminance($b)];

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    /** @return array<string, string> jetons --chart-* de la surface claire, complétés si besoin par ceux de l'option « graphiques sombres » */
    public static function jetonsGraphiques(bool $graphiquesSombres): array
    {
        $css = (string) file_get_contents(__DIR__ . '/../../../assets/styles/theme.css');
        preg_match('/\n:root\s*\{(.*?)\n\}/s', substr($css, (int) strpos($css, 'Graphiques : palette claire')), $clair);
        $jetons = self::lire($clair[1] ?? '');
        if ($graphiquesSombres) {
            preg_match("/data-charts='dark'\\]\\s*\\{(.*?)\\n\\}/s", $css, $sombre);
            $jetons = [...$jetons, ...self::lire($sombre[1] ?? '')];
        }

        return $jetons;
    }

    /** @return array<string, string> */
    private static function lire(string $bloc): array
    {
        preg_match_all('/(--[a-z0-9-]+):\s*(#[0-9A-Fa-f]{6})/', $bloc, $m, PREG_SET_ORDER);

        return array_column($m, 2, 1);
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
