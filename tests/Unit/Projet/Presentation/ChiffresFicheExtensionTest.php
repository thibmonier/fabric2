<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Presentation;

use App\Projet\Presentation\Web\ChiffresFicheExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-040 : la fiche affiche les nombres comme la maquette (jours entiers, euros sans centimes, pourcentages à une décimale).
final class ChiffresFicheExtensionTest extends TestCase
{
    /** @return iterable<string, array{string|int|float, string}> */
    public static function jours(): iterable
    {
        yield 'entier décimal' => ['360.00', '360'];
        yield 'arrondi au plus proche' => ['99.99', '100'];
        yield 'demi-journée arrondie vers le haut' => ['44.50', '45'];
        yield 'milliers insécables' => ['1250.00', "1\u{A0}250"];
        yield 'zéro' => ['0.00', '0'];
        yield 'négatif' => ['-9.99', '−10'];
    }

    #[DataProvider('jours')]
    public function testLesJoursSontArrondisALEntier(string|int|float $valeur, string $attendu): void
    {
        self::assertSame($attendu, ChiffresFicheExtension::joursEntiers($valeur));
    }

    public function testLUniteDesJoursEstInsecable(): void
    {
        self::assertSame("360\u{A0}j", ChiffresFicheExtension::joursEntiers('360.00', true));
    }

    /** @return iterable<string, array{string|int|float, string}> */
    public static function euros(): iterable
    {
        yield 'centimes retirés' => ['122880.40', "122\u{A0}880\u{A0}€"];
        yield 'arrondi au plus proche' => ['22950.50', "22\u{A0}951\u{A0}€"];
        yield 'petit montant' => ['400.00', "400\u{A0}€"];
        yield 'négatif' => ['-87740.00', "−87\u{A0}740\u{A0}€"];
    }

    #[DataProvider('euros')]
    public function testUnMontantSAfficheSansCentimesEtSansRetourALaLigne(string|int|float $valeur, string $attendu): void
    {
        self::assertSame($attendu, ChiffresFicheExtension::euros($valeur));
    }

    /** @return iterable<string, array{string|int|float, int, bool, bool, string}> */
    public static function pourcentages(): iterable
    {
        yield 'une décimale par défaut' => ['27.90', 1, false, false, "27,9\u{A0}%"];
        yield 'zéro décimal conservé' => ['30.00', 1, false, false, "30,0\u{A0}%"];
        yield 'arrondi' => ['22.49', 1, false, false, "22,5\u{A0}%"];
        yield 'zéros inutiles retirés' => ['60.00', 1, true, false, "60\u{A0}%"];
        yield 'décimale utile gardée' => ['62.01', 1, true, false, "62\u{A0}%"];
        yield 'entier' => ['59.40', 0, false, false, "59\u{A0}%"];
        yield 'signe positif dit' => ['12.50', 1, false, true, "+12,5\u{A0}%"];
        yield 'signe négatif vrai moins' => ['-5.00', 1, false, true, "−5,0\u{A0}%"];
    }

    #[DataProvider('pourcentages')]
    public function testUnPourcentageAUneDecimale(string|int|float $valeur, int $decimales, bool $zerosInutiles, bool $signe, string $attendu): void
    {
        self::assertSame($attendu, ChiffresFicheExtension::pourcentage($valeur, $decimales, $zerosInutiles, $signe));
    }

    public function testDesPointsSAfficheNtAvecUneDecimaleEtUnVraiMoins(): void
    {
        self::assertSame('−8,0', ChiffresFicheExtension::nombre('-8.00', 1));
    }

    /** @return iterable<string, array{string, string}> */
    public static function textesDAlerte(): iterable
    {
        yield 'valeur du consommé' => ['99,99 j', '100 j'];
        yield 'budget révisé' => ['Budget révisé : 80,50 j', 'Budget révisé : 81 j'];
        yield 'phrase du moteur' => ['Consommé de 99,99 j pour 80,25 j de budget révisé.', 'Consommé de 100 j pour 80 j de budget révisé.'];
        yield 'une seule décimale' => ['12,5 j', '13 j'];
        yield 'milliers' => ['Budget révisé : 1 234,50 j', "Budget révisé : 1\u{A0}235 j"];
        yield 'jours déjà entiers' => ['360 j', '360 j'];
        yield 'pourcentage laissé tel quel' => ['+12,50 %', '+12,50 %'];
        yield 'euros laissés tels quels' => ['14 400,50 €', '14 400,50 €'];
        yield 'espace insécable avant l\'unité' => ["99,99\u{A0}j", "100\u{A0}j"];
    }

    // US-042 CA-1 : les alertes disent des jours entiers comme la fiche projet ; la valeur de l'API garde ses centièmes.
    #[DataProvider('textesDAlerte')]
    public function testLesJoursDUnTexteDAlerteSontArrondis(string $texte, string $attendu): void
    {
        self::assertSame($attendu, ChiffresFicheExtension::joursDansTexte($texte));
    }
}
