<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPUnit\Framework\TestCase;

// US-065 : un écran ou une API de projet passe par `exigerVoirOuIgnorer` (404 hors périmètre) ; `exigerVoir(` nu renverrait 403 et révélerait le projet.
final class PresentationProjetSans403NuTest extends TestCase
{
    public function testAucunExigerVoirNuDansLaPresentationDuModuleProjet(): void
    {
        $fautifs = [];
        $racine = \dirname(__DIR__, 2) . '/src/Projet/Presentation';
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($racine, \FilesystemIterator::SKIP_DOTS)) as $fichier) {
            \assert($fichier instanceof \SplFileInfo);
            if ('php' === $fichier->getExtension() && 'DroitProjets.php' !== $fichier->getFilename() && 1 === preg_match('/->exigerVoir\(/', (string) file_get_contents($fichier->getPathname()))) {
                $fautifs[] = substr($fichier->getPathname(), \strlen($racine) + 1);
            }
        }

        self::assertSame([], $fautifs, 'Utiliser exigerVoirOuIgnorer (404 hors périmètre).');
    }
}
