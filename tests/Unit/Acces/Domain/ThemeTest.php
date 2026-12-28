<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Domain;

use App\Acces\Domain\Theme;
use App\Acces\Domain\ThemeInconnu;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ThemeTest extends TestCase
{
    public function testLeThemeParDefautEstClair(): void
    {
        self::assertSame(Theme::Clair, Theme::parDefaut());
    }

    #[DataProvider('themesConnus')]
    public function testUneValeurConnueDonneSonTheme(string $valeur, Theme $attendu): void
    {
        self::assertSame($attendu, Theme::depuis($valeur));
    }

    /** @return iterable<string, array{string, Theme}> */
    public static function themesConnus(): iterable
    {
        yield 'clair' => ['clair', Theme::Clair];
        yield 'sombre' => ['sombre', Theme::Sombre];
    }

    #[DataProvider('valeursInconnues')]
    public function testUneValeurInconnueEstRefusee(string $valeur): void
    {
        $this->expectException(ThemeInconnu::class);

        Theme::depuis($valeur);
    }

    /** @return iterable<string, array{string}> */
    public static function valeursInconnues(): iterable
    {
        yield 'violet' => ['violet'];
        yield 'vide' => [''];
        yield 'casse' => ['Sombre'];
    }
}
