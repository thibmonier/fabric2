<?php

declare(strict_types=1);

namespace App\Tests\Unit\Presentation;

use PHPUnit\Framework\TestCase;

// shortcut : assets/styles/theme.css est une copie de design/theme.css (AssetMapper ne sert que assets/) ;
// ce test échoue dès que les deux fichiers divergent. À remplacer par un chemin AssetMapper vers design/ si la copie gêne.
final class ThemeTest extends TestCase
{
    public function testLeThemeServiAuNavigateurEstCeluiDuDesign(): void
    {
        self::assertFileEquals(__DIR__ . '/../../../design/theme.css', __DIR__ . '/../../../assets/styles/theme.css');
    }

    public function testLesFeuillesDeStyleDeLApplicationNUtilisentAucuneCouleurEnDur(): void
    {
        // Un fichier par composant (US-027) : seuls les jetons de theme.css portent des couleurs.
        $feuilles = array_filter(glob(__DIR__ . '/../../../assets/styles/*.css') ?: [], static fn(string $f): bool => 'theme.css' !== basename($f));

        self::assertNotEmpty($feuilles);
        foreach ($feuilles as $feuille) {
            self::assertSame(0, preg_match_all('/#[0-9a-fA-F]{3,8}\b/', (string) file_get_contents($feuille)), basename($feuille));
        }
    }
}
