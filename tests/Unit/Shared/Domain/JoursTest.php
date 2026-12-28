<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain;

use App\Shared\Domain\Jours;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class JoursTest extends TestCase
{
    #[DataProvider('valides')]
    public function testUnNombreValideEstNormaliseADeuxDecimales(string $texte, string $attendu): void
    {
        self::assertSame($attendu, Jours::depuis($texte)->valeur);
    }

    /** @return iterable<string, array{string, string}> */
    public static function valides(): iterable
    {
        yield 'entier' => ['1', '1.00'];
        yield 'une décimale' => ['0.5', '0.50'];
        yield 'deux décimales' => ['12.25', '12.25'];
        yield 'zéro' => ['0', '0.00'];
        yield 'espaces autour' => [' 3 ', '3.00'];
        yield 'maximum' => ['99999.99', '99999.99'];
        yield 'zéros en tête' => ['007', '7.00'];
        yield 'moins zéro' => ['-0', '0.00'];
    }

    #[DataProvider('mauvaisFormat')]
    public function testUnTexteQuiNEstPasUnNombreEstRefuseEnFormat(string $texte): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Jours::depuis($texte);
    }

    /** @return iterable<string, array{string}> */
    public static function mauvaisFormat(): iterable
    {
        yield 'vide' => [''];
        yield 'lettres' => ['abc'];
        yield 'virgule' => ['1,5'];
        yield 'trois décimales' => ['1.234'];
        yield 'point seul' => ['.'];
        yield 'double signe' => ['--1'];
        yield 'signe plus' => ['+1'];
    }

    #[DataProvider('horsBornes')]
    public function testUneValeurHorsBornesEstRefuseeEnValeur(string $texte): void
    {
        $this->expectException(\RangeException::class);

        Jours::depuis($texte);
    }

    /** @return iterable<string, array{string}> */
    public static function horsBornes(): iterable
    {
        yield 'négatif' => ['-1'];
        yield 'négatif décimal' => ['-0.25'];
        yield 'trop grand' => ['100000'];
        yield 'trop grand décimal' => ['100000.00'];
    }
}
