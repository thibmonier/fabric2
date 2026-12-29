<?php

declare(strict_types=1);

namespace App\Tests\Unit\Presentation;

use PHPUnit\Framework\TestCase;

// TASK-127 : deux définitions d'étapes Behat de même phrase provoquent « Ambiguous step » ; le contrôle les détecte avant la fusion des lanes.
final class VerificationEtapesBehatTest extends TestCase
{
    private string $dossier;

    protected function setUp(): void
    {
        $this->dossier = sys_get_temp_dir() . '/etapes-behat-' . bin2hex(random_bytes(4));
        mkdir($this->dossier);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->dossier . '/*.php') ?: []);
        rmdir($this->dossier);
    }

    public function testUneMemePhraseDansDeuxContextesFaitEchouerLeControle(): void
    {
        file_put_contents($this->dossier . '/AContext.php', "<?php\n#[Then('la carte :kpi affiche :valeur')]\nfunction a() {}\n");
        file_put_contents($this->dossier . '/BContext.php', "<?php\n#[Then('la carte :nom affiche :montant')]\nfunction b() {}\n");

        [$code, $sortie] = $this->lancer();

        self::assertSame(1, $code);
        self::assertStringContainsString('la carte :p affiche :p', $sortie);
        self::assertStringContainsString('BContext.php', $sortie);
    }

    public function testDesPhrasesDistinctesOuDeKeywordsDifferentsPassentLeControle(): void
    {
        file_put_contents($this->dossier . '/AContext.php', "<?php\n#[Given('un projet :code')]\n#[When('sur le point hebdomadaire, j\\'ouvre :code')]\n");

        [$code] = $this->lancer();

        self::assertSame(0, $code);
    }

    public function testLesEtapesDeLApplicationSontUniques(): void
    {
        [$code, $sortie] = $this->lancer(__DIR__ . '/../../Behat');

        self::assertSame(0, $code, $sortie);
    }

    /** @return array{int, string} */
    private function lancer(?string $dossier = null): array
    {
        exec(\sprintf('%s %s %s 2>&1', escapeshellarg(PHP_BINARY), escapeshellarg(__DIR__ . '/../../../Tools/verifier-etapes-behat.php'), escapeshellarg($dossier ?? $this->dossier)), $sortie, $code);

        return [$code, implode("\n", $sortie)];
    }
}
