<?php

declare(strict_types=1);

namespace App\Tests\Unit\Presentation;

use App\Tests\Support\Presentation\ContrasteWcag;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-022 CA-4 : le tracé d'un graphique tient 3:1 sur la surface du graphique (WCAG 1.4.11) dans chaque thème,
// graphiques clairs (par défaut, même en thème sombre) et graphiques sombres. US-019 : le segment « congés » (--chart-neutral) est cerné
// par --chart-axis (voir graphique_options.js), qui tient ce 3:1 : le segment lui-même est trop pâle. Calcul sur les jetons de theme.css.
final class ContrasteGraphiquesTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function traces(): iterable
    {
        foreach (['clair' => 'graphiques clairs', 'sombre' => 'graphiques sombres'] as $surface => $libelle) {
            foreach (['--chart-1', '--chart-2', '--chart-3', '--chart-text-muted', '--chart-axis'] as $jeton) {
                yield "$libelle $jeton" => [$surface, $jeton];
            }
        }
    }

    #[DataProvider('traces')]
    public function testLeTraceTientTroisPourUnSurLaSurfaceDuGraphique(string $surface, string $jeton): void
    {
        $jetons = ContrasteWcag::jetonsGraphiques('sombre' === $surface);

        self::assertGreaterThanOrEqual(3.0, ContrasteWcag::rapport($jetons[$jeton], $jetons['--chart-surface']), "$jeton sur --chart-surface ($surface)");
    }

    public function testLeTexteDuGraphiqueTientQuatreVirguleCinqSurSaSurface(): void
    {
        foreach ([false, true] as $sombre) {
            $jetons = ContrasteWcag::jetonsGraphiques($sombre);
            self::assertGreaterThanOrEqual(4.5, ContrasteWcag::rapport($jetons['--chart-text'], $jetons['--chart-surface']));
            self::assertGreaterThanOrEqual(4.5, ContrasteWcag::rapport($jetons['--chart-text-muted'], $jetons['--chart-surface']));
        }
    }

    public function testLesGraphiquesSombresPeuventEtreActivesSurUneCarteDuThemeSombre(): void
    {
        $css = (string) file_get_contents(__DIR__ . '/../../../assets/styles/theme.css');

        self::assertStringContainsString("[data-charts='dark']", $css);
        self::assertStringContainsString('--chart-border', $css);
    }
}
