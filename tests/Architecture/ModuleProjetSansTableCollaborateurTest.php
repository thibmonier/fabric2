<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPUnit\Framework\TestCase;

// US-050 : Deptrac ne voit pas le SQL ; ce test empêche le module Projet de relire la table du module Integration.
final class ModuleProjetSansTableCollaborateurTest extends TestCase
{
    public function testAucunSqlProjetNeLitLaTableCollaborateur(): void
    {
        $fautifs = [];
        $racine = \dirname(__DIR__, 2) . '/src/Projet';
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($racine, \FilesystemIterator::SKIP_DOTS)) as $fichier) {
            \assert($fichier instanceof \SplFileInfo);
            $relatif = substr($fichier->getPathname(), \strlen($racine) + 1);
            if ('php' === $fichier->getExtension() && 1 === preg_match('/\b(FROM|JOIN)\s+collaborateur\b/i', (string) file_get_contents($fichier->getPathname()))) {
                $fautifs[] = $relatif;
            }
        }

        self::assertSame([], $fautifs, 'Le module Projet lit la table collaborateur : passer par un port du noyau partagé.');
    }
}
