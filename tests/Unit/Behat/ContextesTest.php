<?php

declare(strict_types=1);

namespace App\Tests\Unit\Behat;

use App\Tests\Behat\Contextes;
use PHPUnit\Framework\TestCase;

// TASK-193 : les contextes Behat sont découverts par motif, une nouvelle story n'a plus à toucher behat.dist.php.
final class ContextesTest extends TestCase
{
    private string $dossier;

    protected function setUp(): void
    {
        $this->dossier = sys_get_temp_dir() . '/contextes-behat-' . bin2hex(random_bytes(4));
        mkdir($this->dossier);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->dossier . '/*') ?: []);
        rmdir($this->dossier);
    }

    public function testLesContextesSontTrouvesParMotifEtTriesParOrdreAlphabetique(): void
    {
        foreach (['ZetaContext.php', 'AlphaContext.php', 'Outil.php', 'Verifier.php'] as $nom) {
            file_put_contents($this->dossier . '/' . $nom, "<?php\n");
        }

        $classes = Contextes::decouvrir($this->dossier, 'Demo\\', false);

        self::assertSame(['Demo\\AlphaContext', 'Demo\\ZetaContext'], $classes);
    }

    public function testUnFichierContexteSansLaClasseAttendueFaitEchouerLeChargement(): void
    {
        file_put_contents($this->dossier . '/OrphelinContext.php', "<?php\n");

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('OrphelinContext');

        Contextes::decouvrir($this->dossier, 'Demo\\');
    }

    public function testChaqueFichierContexteDeLApplicationEstCharge(): void
    {
        $fichiers = array_map(basename(...), glob(__DIR__ . '/../../Behat/*Context.php') ?: []);

        $classes = Contextes::decouvrir(__DIR__ . '/../../Behat');

        self::assertNotSame([], $fichiers);
        self::assertSame(
            array_map(static fn (string $f): string => 'App\\Tests\\Behat\\' . basename($f, '.php'), $fichiers),
            $classes,
        );
    }
}
