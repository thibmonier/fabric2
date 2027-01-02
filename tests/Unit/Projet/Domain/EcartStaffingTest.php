<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\EcartStaffing;
use App\Projet\Domain\SemaineAffectee;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-061 : écart = reste à faire − jours affectés, avec le ferme seul puis avec le provisoire en plus (CA-1, CA-5).
final class EcartStaffingTest extends TestCase
{
    public function testLEcartEstLeResteAFaireMoinsLesJoursAffectes(): void
    {
        $ecart = EcartStaffing::calculer(14600, [$this->semaine('2027-01-04', 10000, 1000), $this->semaine('2027-01-11', 0, 1000)]);

        self::assertSame(['100.00', '20.00'], [$ecart->affecteFermeTexte(), $ecart->affecteProvisoireTexte()]);
        self::assertSame(['46.00', '26.00'], [$ecart->ecartFermeTexte(), $ecart->ecartAvecProvisoireTexte()]);
        self::assertFalse($ecart->estCouvert());
    }

    /** @return iterable<string, array{int, list<array{int, int}>, string, string, bool}> */
    public static function bornes(): iterable
    {
        yield 'cumul exact' => [1000, [[600, 400]], '4.00', '0.00', true];
        yield 'juste insuffisant' => [1001, [[600, 400]], '4.01', '0.01', false];
        yield 'surplus : écart négatif' => [500, [[600, 400]], '-1.00', '-5.00', true];
        yield 'reste à faire nul' => [0, [[600, 400]], '-6.00', '-10.00', true];
        yield 'aucune affectation' => [2600, [], '26.00', '26.00', false];
        yield 'aucune affectation, reste à faire nul' => [0, [], '0.00', '0.00', true];
    }

    /**
     * @param list<array{int, int}> $jours ferme et provisoire de chaque semaine
     */
    #[DataProvider('bornes')]
    public function testLesBornes(int $reste, array $jours, string $ecartFerme, string $ecartTotal, bool $couvert): void
    {
        $semaines = [];
        foreach ($jours as $rang => [$ferme, $provisoire]) {
            $semaines[] = $this->semaine((new \DateTimeImmutable('2027-01-04'))->modify(\sprintf('+%d weeks', $rang))->format('Y-m-d'), $ferme, $provisoire);
        }

        $ecart = EcartStaffing::calculer($reste, $semaines);

        self::assertSame([$ecartFerme, $ecartTotal, $couvert], [$ecart->ecartFermeTexte(), $ecart->ecartAvecProvisoireTexte(), $ecart->estCouvert()]);
    }

    private function semaine(string $lundi, int $ferme, int $provisoire): SemaineAffectee
    {
        return new SemaineAffectee(new \DateTimeImmutable($lundi), $ferme, $provisoire);
    }
}
