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

    public function testLaFeuilleDeStyleDeLaCoqueNUtiliseAucuneCouleurEnDur(): void
    {
        $css = (string) file_get_contents(__DIR__ . '/../../../assets/styles/app.css');

        // #fff est toléré : texte de la marque sur le fond sombre de la navigation, sans jeton dédié dans le thème.
        self::assertSame(1, preg_match_all('/#[0-9a-fA-F]{3,8}\b/', $css));
    }
}
