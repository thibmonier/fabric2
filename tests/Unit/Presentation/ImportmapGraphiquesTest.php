<?php

declare(strict_types=1);

namespace App\Tests\Unit\Presentation;

use PHPUnit\Framework\TestCase;

// US-022 / TASK-189 : ECharts est servi par AssetMapper depuis assets/vendor (importmap:install), jamais depuis un CDN au chargement
// de la page : la CSP n'autorise que 'self' et le nonce.
final class ImportmapGraphiquesTest extends TestCase
{
    public function testEChartsEstDansLImportmapEnModuleEsSansCdn(): void
    {
        /** @var array<string, array<string, mixed>> $importmap */
        $importmap = require __DIR__ . '/../../../importmap.php';

        self::assertArrayHasKey('echarts/dist/echarts.esm.min.mjs', $importmap);
        foreach ($importmap as $entree) {
            self::assertArrayNotHasKey('url', $entree, 'Aucune entrée n\'est servie par URL externe.');
            self::assertStringNotContainsString('http', \is_string($entree['path'] ?? null) ? $entree['path'] : '');
        }
    }

    public function testLeControleurImporteEChartsParLImportmapEtNaucunCdn(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../../../assets/controllers/graphique_controller.js');

        self::assertStringContainsString("from 'echarts/dist/echarts.esm.min.mjs'", $source);
        self::assertStringNotContainsString('http', $source);
        self::assertStringNotContainsString('setAttribute(\'style\'', $source);
    }

    public function testLeRenduEstEnSvgPourNePasInjecterDeStyleEnLigne(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../../../assets/controllers/graphique_controller.js');

        self::assertStringContainsString("renderer: 'svg'", $source);
    }
}
