<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\Quantite;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class QuantiteTest extends TestCase
{
    #[DataProvider('textes')]
    public function testUnNombreDecimalSeLitEtSeReecritAvecDeuxDecimales(string $entree, string $attendu): void
    {
        self::assertSame($attendu, Quantite::depuis($entree)->enTexte());
    }

    /** @return iterable<string, array{string, string}> */
    public static function textes(): iterable
    {
        yield 'entier' => ['98', '98.00'];
        yield 'une décimale' => ['44.5', '44.50'];
        yield 'deux décimales' => ['142.50', '142.50'];
        yield 'zéro' => ['0', '0.00'];
        yield 'moins de un' => ['0.05', '0.05'];
        yield 'négatif' => ['-7.5', '-7.50'];
        yield 'négatif inférieur à un' => ['-0.05', '-0.05'];
        yield 'espaces autour' => [' 12.5 ', '12.50'];
    }

    #[DataProvider('invalides')]
    public function testUnTexteQuiNEstPasUnNombreEstRefuse(string $entree): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Quantite::depuis($entree);
    }

    /** @return iterable<string, array{string}> */
    public static function invalides(): iterable
    {
        yield 'vide' => [''];
        yield 'lettres' => ['abc'];
        yield 'virgule' => ['1,5'];
        yield 'trois décimales' => ['1.234'];
        yield 'signe seul' => ['-'];
        yield 'deux signes' => ['--1'];
        yield 'plus' => ['+1'];
        yield 'point seul' => ['.5'];
    }

    public function testAdditionnerEtSoustraire(): void
    {
        $a = Quantite::depuis('98.00');
        $b = Quantite::depuis('44.50');

        self::assertSame('142.50', $a->plus($b)->enTexte());
        self::assertSame('53.50', $a->moins($b)->enTexte());
        self::assertSame('-53.50', $b->moins($a)->enTexte());
    }

    public function testLeZeroEstNeutre(): void
    {
        self::assertSame('0.00', Quantite::zero()->enTexte());
        self::assertTrue(Quantite::zero()->estNul());
        self::assertFalse(Quantite::depuis('0.01')->estNul());
        self::assertFalse(Quantite::depuis('-0.01')->estNul());
    }

    public function testLeSigneSeLitSurLeNombre(): void
    {
        self::assertTrue(Quantite::depuis('-0.01')->estNegatif());
        self::assertFalse(Quantite::depuis('0')->estNegatif());
        self::assertFalse(Quantite::depuis('0.01')->estNegatif());
    }

    #[DataProvider('rapports')]
    public function testLeRapportEnPourcentEstArrondiAuCentieme(string $numerateur, string $base, string $attendu): void
    {
        self::assertSame($attendu, Quantite::depuis($numerateur)->enPourcentDe(Quantite::depuis($base)));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function rapports(): iterable
    {
        yield 'dérive du cahier des charges' => ['7.5', '135', '5.56'];
        yield 'moitié' => ['50', '100', '50.00'];
        yield 'au-dessus de 100' => ['150', '100', '150.00'];
        yield 'arrondi à la hausse' => ['1', '3', '33.33'];
        yield 'arrondi au demi supérieur' => ['0.05', '8', '0.63'];
        yield 'négatif arrondi en s\'éloignant de zéro' => ['-0.05', '8', '-0.63'];
        yield 'nul' => ['0', '135', '0.00'];
    }

    public function testUnRapportSurUneBaseNulleEstRefuse(): void
    {
        $this->expectException(\DivisionByZeroError::class);

        Quantite::depuis('1')->enPourcentDe(Quantite::zero());
    }

    #[DataProvider('proportions')]
    public function testUneProportionSArronditAuCentiemeEnSEloignantDeZero(string $quantite, string $numerateur, string $denominateur, string $attendu): void
    {
        self::assertSame($attendu, Quantite::depuis($quantite)->proportion(Quantite::depuis($numerateur), Quantite::depuis($denominateur))->enTexte());
    }

    /** @return iterable<string, array{string, string, string, string}> */
    public static function proportions(): iterable
    {
        yield 'exacte' => ['1000', '10', '20', '500.00'];
        yield 'au tiers' => ['100', '1', '3', '33.33'];
        yield 'aux deux tiers, arrondi supérieur' => ['100', '2', '3', '66.67'];
        yield 'demi-centime, arrondi en s\'éloignant de zéro' => ['0.01', '0.5', '1', '0.01'];
        yield 'négatif' => ['-100', '2', '3', '-66.67'];
        yield 'dénominateur négatif' => ['100', '2', '-3', '-66.67'];
        yield 'deux négatifs' => ['-100', '-2', '3', '66.67'];
        yield 'nul' => ['0', '2', '3', '0.00'];
    }

    public function testUneProportionDeBaseNulleLeveUneErreur(): void
    {
        $this->expectException(\DivisionByZeroError::class);

        Quantite::depuis('1')->proportion(Quantite::depuis('1'), Quantite::zero());
    }

    public function testUnDepassementDeCapaciteNEstJamaisUneValeurFausse(): void
    {
        $this->expectException(\RangeException::class);

        Quantite::depuis('999999999999.99')->proportion(Quantite::depuis('999999999999.99'), Quantite::depuis('1'));
    }

    public function testLeDernierProduitQuiTientDansUnEntierEstCalcule(): void
    {
        // (2^31 − 1) × (2^31 + 1) = 2^62 − 1, la limite : 21 474 836,47 × 21 474 836,49 ÷ 0,01
        $resultat = Quantite::depuis('21474836.47')->proportion(Quantite::depuis('21474836.49'), Quantite::depuis('0.01'));

        self::assertSame('46116860184273879.03', $resultat->enTexte());
    }

    public function testUnProduitUnPeuAuDessusDeLaLimiteEstRefuse(): void
    {
        $this->expectException(\RangeException::class);

        // 2^31 × 2^31 = 2^62, un de plus que la limite
        Quantite::depuis('21474836.48')->proportion(Quantite::depuis('21474836.48'), Quantite::depuis('0.01'));
    }

    public function testPlusGrandQueCompareStrictement(): void
    {
        self::assertTrue(Quantite::depuis('5.01')->plusGrandQue(Quantite::depuis('5')));
        self::assertFalse(Quantite::depuis('5')->plusGrandQue(Quantite::depuis('5')));
        self::assertFalse(Quantite::depuis('4.99')->plusGrandQue(Quantite::depuis('5')));
    }
}
