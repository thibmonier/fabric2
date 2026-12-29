<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\Jalon;
use App\Projet\Domain\PointHebdoInvalide;
use App\Projet\Domain\SuiviJalon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-013 : dérive de date depuis la semaine précédente (CA-1, CA-2) et confiance de 1 à 5 (CA-4).
final class SuiviJalonTest extends TestCase
{
    private const string JALON = '0194f1c2-0005-7000-8000-000000000001';

    public function testUnJalonPasseDu15Au22JanvierDeriveDe7Jours(): void
    {
        $precedent = SuiviJalon::constater($this->jalon('2027-01-15'), new \DateTimeImmutable('2027-01-15'), null, 4);

        $suivi = SuiviJalon::constater($this->jalon('2027-01-15'), new \DateTimeImmutable('2027-01-22'), $precedent, 3);

        self::assertSame(7, $suivi->deriveJours);
        self::assertSame(3, $suivi->confiance);
        self::assertEquals(new \DateTimeImmutable('2027-01-22'), $suivi->date);
    }

    public function testUneDateInchangeeDerive0Jour(): void
    {
        $precedent = SuiviJalon::constater($this->jalon('2027-01-15'), new \DateTimeImmutable('2027-01-15'), null, 4);

        self::assertSame(0, SuiviJalon::constater($this->jalon('2027-01-15'), new \DateTimeImmutable('2027-01-15'), $precedent, 4)->deriveJours);
    }

    public function testUnJalonAvanceDeriveNegativement(): void
    {
        $precedent = SuiviJalon::constater($this->jalon('2027-01-22'), new \DateTimeImmutable('2027-01-22'), null, 4);

        self::assertSame(-7, SuiviJalon::constater($this->jalon('2027-01-22'), new \DateTimeImmutable('2027-01-15'), $precedent, 4)->deriveJours);
    }

    public function testSansPointPrecedentOuAvecUnAutreJalonLaDeriveVaut0(): void
    {
        self::assertSame(0, SuiviJalon::constater($this->jalon('2027-01-15'), new \DateTimeImmutable('2027-01-15'), null, 4)->deriveJours);

        $autre = SuiviJalon::constater(new Jalon('autre-jalon', 'p', 'Livraison', new \DateTimeImmutable('2027-03-01'), null), new \DateTimeImmutable('2027-03-01'), null, 2);
        self::assertSame(0, SuiviJalon::constater($this->jalon('2027-01-15'), new \DateTimeImmutable('2027-01-15'), $autre, 4)->deriveJours);
    }

    /** @return iterable<string, array{int}> */
    public static function confiancesHorsBornes(): iterable
    {
        yield 'zéro' => [0];
        yield 'six' => [6];
        yield 'négative' => [-1];
    }

    #[DataProvider('confiancesHorsBornes')]
    public function testUneConfianceHorsBornesEstRefuseeSurLeChamp(int $confiance): void
    {
        try {
            SuiviJalon::constater($this->jalon('2027-01-15'), new \DateTimeImmutable('2027-01-15'), null, $confiance);
            self::fail('Refus attendu.');
        } catch (PointHebdoInvalide $erreur) {
            self::assertSame('confianceJalon', $erreur->champ);
        }
    }

    public function testLesBornesSontAcceptees(): void
    {
        foreach ([1, 5] as $confiance) {
            self::assertSame($confiance, SuiviJalon::constater($this->jalon('2027-01-15'), new \DateTimeImmutable('2027-01-15'), null, $confiance)->confiance);
        }
    }

    private function jalon(string $date): Jalon
    {
        return new Jalon(self::JALON, 'p', 'Recette usager', new \DateTimeImmutable($date), null);
    }
}
