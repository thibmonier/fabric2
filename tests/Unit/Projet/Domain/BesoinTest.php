<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\Besoin;
use App\Projet\Domain\CertitudeBesoin;
use App\Projet\Domain\ChampsInvalides;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-047 : un besoin de staffing (profil, jours par semaine de 0,5 à 5 par pas de 0,5, période, certitude) déclaré par le chef de projet.
final class BesoinTest extends TestCase
{
    public function testUnBesoinValideEstDeclare(): void
    {
        $besoin = $this->declarer('dev_back', '3', '18/01/2027', '12/02/2027', 'ferme');

        self::assertSame('3.0', $besoin->joursParSemaine);
        self::assertSame(['2027-01-18', '2027-02-12'], [$besoin->du->format('Y-m-d'), $besoin->au->format('Y-m-d')]);
        self::assertSame(CertitudeBesoin::Ferme, $besoin->certitude);
        self::assertSame('camille-cp', $besoin->declarePar);
    }

    /** @return iterable<string, array{string, string}> */
    public static function joursValides(): iterable
    {
        yield 'demi-journée' => ['0.5', '0.5'];
        yield 'virgule française' => ['2,5', '2.5'];
        yield 'entier' => ['5', '5.0'];
        yield 'espaces autour' => [' 4 ', '4.0'];
    }

    #[DataProvider('joursValides')]
    public function testLesJoursSontNormalises(string $saisie, string $attendu): void
    {
        self::assertSame($attendu, $this->declarer('qa', $saisie, '18/01/2027', '18/01/2027', 'probable')->joursParSemaine);
    }

    /** @return iterable<string, array{string}> */
    public static function joursInvalides(): iterable
    {
        yield 'vide' => [''];
        yield 'zéro' => ['0'];
        yield 'moins de 0,5' => ['0.25'];
        yield 'plus de 5' => ['5.5'];
        yield 'hors du pas de 0,5' => ['2.3'];
        yield 'négatif' => ['-1'];
        yield 'texte' => ['trois'];
    }

    #[DataProvider('joursInvalides')]
    public function testDesJoursInvalidesSontRefuses(string $saisie): void
    {
        $erreurs = $this->erreurs('dev_back', $saisie, '18/01/2027', '12/02/2027', 'ferme');

        self::assertSame(['jours' => 'Saisissez un nombre de jours par semaine, de 0,5 à 5, par pas de 0,5.'], $erreurs);
    }

    public function testCA2UnMessageParChampManquant(): void
    {
        $erreurs = $this->erreurs('', '', '', '', '');

        self::assertSame(['profil', 'jours', 'du', 'au', 'certitude'], array_keys($erreurs));
        self::assertSame('Choisissez un profil dans la liste.', $erreurs['profil']);
        self::assertSame('Choisissez ferme ou probable.', $erreurs['certitude']);
        self::assertSame('Date attendue au format jj/mm/aaaa.', $erreurs['du']);
    }

    public function testCA2LaFinNePeutPasPrecederLeDebut(): void
    {
        $erreurs = $this->erreurs('dev_back', '3', '12/02/2027', '18/01/2027', 'ferme');

        self::assertSame(['au' => 'La date de fin doit être le jour du début ou après.'], $erreurs);
    }

    public function testUneDateIllisibleOuInexistanteEstRefusee(): void
    {
        self::assertSame(['du', 'au'], array_keys($this->erreurs('dev_back', '3', '31/02/2027', 'demain', 'ferme')));
    }

    public function testUnBesoinDUnSeulJourEstValide(): void
    {
        $besoin = $this->declarer('dev_back', '1', '2027-01-18', '2027-01-18', 'ferme');

        self::assertEquals($besoin->du, $besoin->au);
    }

    private function declarer(string $profil, string $jours, string $du, string $au, string $certitude): Besoin
    {
        return Besoin::declarer('b-1', 'p-1', $profil, $jours, $du, $au, $certitude, 'camille-cp', new \DateTimeImmutable('2027-01-04T09:00:00+01:00'));
    }

    /** @return array<string, string> */
    private function erreurs(string $profil, string $jours, string $du, string $au, string $certitude): array
    {
        try {
            $this->declarer($profil, $jours, $du, $au, $certitude);
        } catch (ChampsInvalides $erreur) {
            return $erreur->erreurs;
        }
        self::fail('Une saisie invalide doit être refusée.');
    }
}
