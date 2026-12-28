<?php

declare(strict_types=1);

namespace App\Tests\Unit\Presentation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-027 CA-5 : la CSP (style-src 'self', sans nonce) interdit tout style= ; la garde échoue dès qu'un gabarit en contient un.
final class GardeStylesInlineTest extends TestCase
{
    private string $dossier;

    protected function setUp(): void
    {
        $this->dossier = sys_get_temp_dir() . '/garde-styles-' . bin2hex(random_bytes(4));
        mkdir($this->dossier . '/sous-dossier', recursive: true);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->dossier . '/{,sous-dossier/}*.twig', GLOB_BRACE) ?: []);
        rmdir($this->dossier . '/sous-dossier');
        rmdir($this->dossier);
    }

    #[DataProvider('gabaritsFautifs')]
    public function testUnGabaritContenantStyleFaitEchouerLaGarde(string $contenu): void
    {
        file_put_contents($this->dossier . '/sous-dossier/fautif.html.twig', $contenu);

        [$code, $sortie] = $this->lancer($this->dossier);

        self::assertSame(1, $code);
        self::assertStringContainsString('fautif.html.twig', $sortie);
    }

    /** @return iterable<string, array{string}> */
    public static function gabaritsFautifs(): iterable
    {
        yield 'attribut simple' => ['<p style="color: red">Texte</p>'];
        yield 'espaces et majuscules' => ['<p STYLE = "color: red">Texte</p>'];
        yield 'attribut Twig' => ["<p class=\"a\" style='{{ largeur }}'>Texte</p>"];
    }

    public function testDesGabaritsSansStyleInlineFontReussirLaGarde(): void
    {
        file_put_contents($this->dossier . '/propre.html.twig', '<p class="styled">Un style de texte, sans attribut.</p>');

        [$code] = $this->lancer($this->dossier);

        self::assertSame(0, $code);
    }

    public function testLesGabaritsDeLApplicationNeContiennentAucunStyleInline(): void
    {
        [$code, $sortie] = $this->lancer(__DIR__ . '/../../../templates');

        self::assertSame(0, $code, $sortie);
    }

    /** @return array{int, string} */
    private function lancer(string $dossier): array
    {
        exec(\sprintf('%s %s %s 2>&1', escapeshellarg(PHP_BINARY), escapeshellarg(__DIR__ . '/../../../Tools/verifier-styles-inline.php'), escapeshellarg($dossier)), $sortie, $code);

        return [$code, implode("\n", $sortie)];
    }
}
