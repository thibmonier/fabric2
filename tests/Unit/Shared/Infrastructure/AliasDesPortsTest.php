<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure;

use PHPUnit\Framework\TestCase;

// TASK-194 : un port du Domain s'associe à son adaptateur par #[AsAlias] sur l'adaptateur, jamais par une ligne de services.yaml (fichier de conflits entre lanes).
final class AliasDesPortsTest extends TestCase
{
    public function testServicesYamlNeListePlusAucunAdaptateurDInfrastructure(): void
    {
        $lignes = file(__DIR__ . '/../../../../config/services.yaml', FILE_IGNORE_NEW_LINES) ?: [];

        $alias = array_values(array_filter($lignes, static fn (string $l): bool => 1 === preg_match('/^\s+App\\\\\S+: \'@App\\\\\S*\\\\Infrastructure\\\\/', $l)));

        self::assertSame([], $alias, "Utiliser #[AsAlias(Port::class)] sur l'adaptateur.");
    }

    public function testUnPortN_aQuUneSeuleImplementationAliasee(): void
    {
        $ports = [];
        foreach ($this->fichiersDeSrc() as $fichier) {
            preg_match_all('/#\[AsAlias\(\s*([\w\\\\]+)::class/', (string) file_get_contents($fichier), $correspondances);
            foreach ($correspondances[1] as $port) {
                $ports[$port][] = basename($fichier);
            }
        }

        $doublons = array_filter($ports, static fn (array $f): bool => \count($f) > 1);

        self::assertNotSame([], $ports);
        self::assertSame([], $doublons);
    }

    /**
     * @return list<string>
     */
    private function fichiersDeSrc(): array
    {
        $fichiers = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(__DIR__ . '/../../../../src', \FilesystemIterator::SKIP_DOTS)) as $f) {
            if ($f instanceof \SplFileInfo && 'php' === $f->getExtension()) {
                $fichiers[] = $f->getPathname();
            }
        }

        return $fichiers;
    }
}
