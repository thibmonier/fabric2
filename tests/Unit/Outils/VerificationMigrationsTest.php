<?php

declare(strict_types=1);

namespace App\Tests\Unit\Outils;

use PHPUnit\Framework\TestCase;

// TASK-196 : deux lanes qui créent la même version, ou une version hors de la plage de la lane, sont détectées avant la fusion.
final class VerificationMigrationsTest extends TestCase
{
    private string $dossier;

    protected function setUp(): void
    {
        $this->dossier = sys_get_temp_dir() . '/migrations-' . bin2hex(random_bytes(4));
        mkdir($this->dossier);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->dossier . '/*') ?: []);
        rmdir($this->dossier);
    }

    public function testDesMigrationsDistinctesPassentLeControle(): void
    {
        $this->migration('20261229100000');
        $this->migration('20261230010000');

        [$code, $sortie] = $this->lancer();

        self::assertSame(0, $code, $sortie);
    }

    public function testUneClasseDeMigrationDeclareeDansDeuxFichiersFaitEchouerLeControle(): void
    {
        $this->migration('20261230010000');
        file_put_contents($this->dossier . '/Version20261230010000_copie.php', $this->contenu('20261230010000'));

        [$code, $sortie] = $this->lancer();

        self::assertSame(1, $code);
        self::assertStringContainsString('Version20261230010000', $sortie);
        self::assertStringContainsString('en double', $sortie);
    }

    public function testUnFichierDontLeNomNEstPasUneVersionFaitEchouerLeControle(): void
    {
        file_put_contents($this->dossier . '/Version2026.php', "<?php\n");

        [$code, $sortie] = $this->lancer();

        self::assertSame(1, $code);
        self::assertStringContainsString('Version2026.php', $sortie);
    }

    public function testUneClasseDontLeNomDiffereDuFichierFaitEchouerLeControle(): void
    {
        file_put_contents($this->dossier . '/Version20261230010000.php', $this->contenu('20261230019999'));

        [$code, $sortie] = $this->lancer();

        self::assertSame(1, $code);
        self::assertStringContainsString('illisible', $sortie);
    }

    public function testUneNouvelleMigrationHorsDeLaPlageDeLaLaneFaitEchouerLeControle(): void
    {
        $this->migration('20261230010000');
        $this->migration('20261230020000');

        [$code, $sortie] = $this->lancer('--plage=2026123001', 'Version20261230010000.php', 'Version20261230020000.php');

        self::assertSame(1, $code);
        self::assertStringContainsString('Version20261230020000', $sortie);
        self::assertStringContainsString('hors de la plage 2026123001', $sortie);
    }

    public function testLesNouvellesMigrationsDansLaPlagePassentLeControle(): void
    {
        $this->migration('20261229100000');
        $this->migration('20261230010100');

        [$code, $sortie] = $this->lancer('--plage=2026123001', 'Version20261230010100.php');

        self::assertSame(0, $code, $sortie);
    }

    private function migration(string $version): void
    {
        file_put_contents($this->dossier . '/Version' . $version . '.php', $this->contenu($version));
    }

    private function contenu(string $version): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace DoctrineMigrations;\n\nfinal class Version{$version} extends AbstractMigration {}\n";
    }

    /** @return array{int, string} */
    private function lancer(string ...$options): array
    {
        $arguments = array_map(escapeshellarg(...), [...$options]);
        exec(\sprintf('%s %s %s %s 2>&1', escapeshellarg(PHP_BINARY), escapeshellarg(__DIR__ . '/../../../Tools/verifier-migrations.php'), escapeshellarg($this->dossier), implode(' ', $arguments)), $sortie, $code);

        return [$code, implode("\n", $sortie)];
    }
}
