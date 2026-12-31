<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\OccupationPersonneSemaine;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SeuilsOccupation;
use App\Statistiques\Domain\StatutOccupation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-046, ADR-012 : taux d'occupation d'une personne et son statut (libre, sous-chargée sous 80 %, au-dessus de 100 %, congés).
final class OccupationPersonneSemaineTest extends TestCase
{
    #[DataProvider('cas')]
    public function testLeTauxEtLeStatut(string $capacite, string $conges, string $ferme, string $provisoire, ?string $taux, StatutOccupation $statut): void
    {
        $ligne = self::ligne($capacite, $conges, $ferme, $provisoire);

        self::assertSame($taux, $ligne->taux()?->enTexte());
        self::assertSame($statut, $ligne->statut(self::seuils()));
    }

    /** @return iterable<string, array{string, string, string, string, ?string, StatutOccupation}> */
    public static function cas(): iterable
    {
        yield 'aucune affectation : libre, jamais 0 %' => ['5', '0', '0', '0', '0.00', StatutOccupation::Libre];
        yield 'sous 80 %' => ['5', '0', '3.5', '0', '70.00', StatutOccupation::SousCharge];
        yield 'pile à 80 %' => ['5', '0', '4', '0', '80.00', StatutOccupation::Normal];
        yield 'pile à 100 %' => ['5', '0', '3', '2', '100.00', StatutOccupation::Normal];
        yield 'au-dessus de 100 %' => ['5', '0', '5', '1.25', '125.00', StatutOccupation::Surcharge];
        yield 'congés déduits de la capacité' => ['5', '1', '4', '0', '100.00', StatutOccupation::Normal];
        yield 'semaine entière de congés' => ['5', '5', '0', '0', null, StatutOccupation::Conges];
        yield 'congés malgré une affectation' => ['5', '5', '2', '0', null, StatutOccupation::Conges];
        yield 'capacité nulle sans congés' => ['0', '0', '0', '0', null, StatutOccupation::Normal];
    }

    public function testLesSeuilsSontCeuxDeLaBase(): void
    {
        $ligne = self::ligne('5', '0', '4.5', '0');

        self::assertSame(StatutOccupation::Normal, $ligne->statut(self::seuils()));
        self::assertSame(StatutOccupation::SousCharge, $ligne->statut(new SeuilsOccupation(Quantite::depuis('95'), Quantite::depuis('110'))));
        self::assertSame(StatutOccupation::Surcharge, $ligne->statut(new SeuilsOccupation(Quantite::depuis('50'), Quantite::depuis('80'))));
    }

    public function testLesJoursLibresSontLaCapaciteNetteNonAffectee(): void
    {
        self::assertSame('1.00', self::ligne('5', '1', '3', '0')->joursLibres()->enTexte());
        self::assertSame('0.00', self::ligne('5', '0', '6', '0')->joursLibres()->enTexte(), 'Jamais négatif.');
    }

    public function testLeSeuilDeSurchargeDoitDepasserCeluiDeSousCharge(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SeuilsOccupation(Quantite::depuis('100'), Quantite::depuis('80'));
    }

    private static function seuils(): SeuilsOccupation
    {
        return new SeuilsOccupation(Quantite::depuis('80'), Quantite::depuis('100'));
    }

    private static function ligne(string $capacite, string $conges, string $ferme, string $provisoire): OccupationPersonneSemaine
    {
        return new OccupationPersonneSemaine(
            'id-1',
            'Julie',
            'dev_back',
            new \DateTimeImmutable('2027-01-04'),
            Quantite::depuis($capacite),
            Quantite::depuis($ferme),
            Quantite::depuis($provisoire),
            Quantite::depuis($conges),
        );
    }
}
