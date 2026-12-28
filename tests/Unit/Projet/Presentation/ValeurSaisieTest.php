<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Presentation;

use App\Projet\Presentation\Web\ValeurSaisie;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-033 : le bouton d'une ligne n'est actif que si la valeur saisie diffère de la valeur enregistrée (même règle que le contrôleur Stimulus raf-modifie).
final class ValeurSaisieTest extends TestCase
{
    #[DataProvider('cas')]
    public function testLeBoutonNEstActifQueSiLaValeurChange(string $saisie, ?string $enregistree, bool $attendu): void
    {
        self::assertSame($attendu, ValeurSaisie::differe($saisie, $enregistree));
    }

    /** @return iterable<string, array{string, ?string, bool}> */
    public static function cas(): iterable
    {
        yield 'identique' => ['84', '84', false];
        yield 'virgule et point sont la même valeur' => ['42,5', '42.5', false];
        yield 'zéros de fin ignorés' => ['84', '84.00', false];
        yield 'valeur modifiée' => ['85', '84', true];
        yield 'champ vidé : rien à enregistrer' => ['', '84', false];
        yield 'lot sans saisie et champ vide' => ['', null, false];
        yield 'lot sans saisie et zéro saisi' => ['0', null, true];
        yield 'texte non numérique : le serveur dira pourquoi' => ['beaucoup', '84', true];
        yield 'espaces autour ignorés' => [' 84 ', '84', false];
    }

    #[DataProvider('affichages')]
    public function testLaValeurEnregistreeSeMetEnFormeDeSaisie(string $jours, string $attendu): void
    {
        self::assertSame($attendu, ValeurSaisie::enSaisie($jours));
    }

    /** @return iterable<string, array{string, string}> */
    public static function affichages(): iterable
    {
        yield 'entier' => ['84.00', '84'];
        yield 'décimale' => ['42.50', '42,5'];
        yield 'deux décimales' => ['12.25', '12,25'];
        yield 'zéro' => ['0.00', '0'];
        yield 'centaines' => ['100.00', '100'];
        yield 'sans partie décimale' => ['100', '100'];
    }
}
