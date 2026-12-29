<?php

declare(strict_types=1);

namespace App\Tests\Unit\Outils;

use PHPUnit\Framework\TestCase;

// TASK-196 : une résolution de conflit qui laisse un marqueur ou une accolade casse un fichier PHP ; `php -l` l'attrape avant le push.
final class VerificationSyntaxePhpTest extends TestCase
{
    private string $dossier;

    protected function setUp(): void
    {
        $this->dossier = sys_get_temp_dir() . '/syntaxe-' . bin2hex(random_bytes(4));
        mkdir($this->dossier);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->dossier . '/*') ?: []);
        rmdir($this->dossier);
    }

    public function testDesFichiersValidesPassentLeControle(): void
    {
        file_put_contents($this->dossier . '/ok.php', "<?php\necho 1;\n");

        [$code, $sortie] = $this->lancer($this->dossier . '/ok.php');

        self::assertSame(0, $code, $sortie);
    }

    public function testUnMarqueurDeConflitLaisseDansUnFichierFaitEchouerLeControle(): void
    {
        file_put_contents($this->dossier . '/ok.php', "<?php\necho 1;\n");
        file_put_contents($this->dossier . '/casse.php', "<?php\n<<<<<<< HEAD\necho 1;\n=======\necho 2;\n>>>>>>> lane\n");

        [$code, $sortie] = $this->lancer($this->dossier . '/ok.php', $this->dossier . '/casse.php');

        self::assertNotSame(0, $code);
        self::assertStringContainsString('casse.php', $sortie);
    }

    public function testUnFichierSupprimeParLaFusionEstIgnore(): void
    {
        [$code, $sortie] = $this->lancer($this->dossier . '/absent.php');

        self::assertSame(0, $code, $sortie);
    }

    /** @return array{int, string} */
    private function lancer(string ...$fichiers): array
    {
        exec(\sprintf('PHP_BIN=%s bash %s %s 2>&1', escapeshellarg(PHP_BINARY), escapeshellarg(__DIR__ . '/../../../Tools/verifier-syntaxe-php.sh'), implode(' ', array_map(escapeshellarg(...), $fichiers))), $sortie, $code);

        return [$code, implode("\n", $sortie)];
    }
}
