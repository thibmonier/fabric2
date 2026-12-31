<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\LigneCouverture;
use App\Statistiques\Domain\Quantite;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-047, ADR-012 : besoin non couvert = besoin déclaré moins jours affectés (ferme et provisoire) du même profil sur le même projet.
final class LigneCouvertureTest extends TestCase
{
    #[DataProvider('cas')]
    public function testLeBesoinNonCouvert(string $besoin, string $ferme, string $provisoire, string $nonCouvert, bool $couvert, bool $enProvisoire): void
    {
        $ligne = new LigneCouverture('b-1', 'p-1', 'dev_back', new \DateTimeImmutable('2027-01-18'), Quantite::depuis($besoin), Quantite::depuis($ferme), Quantite::depuis($provisoire));

        self::assertSame($nonCouvert, $ligne->nonCouvert()->enTexte());
        self::assertSame($couvert, $ligne->estCouvert());
        self::assertSame($enProvisoire, $ligne->couvertEnProvisoire());
    }

    /** @return iterable<string, array{string, string, string, string, bool, bool}> */
    public static function cas(): iterable
    {
        yield 'aucune affectation' => ['3', '0', '0', '3.00', false, false];
        yield 'partiellement couvert' => ['3', '1.5', '0', '1.50', false, false];
        yield 'couvert en ferme' => ['3', '3', '0', '0.00', true, false];
        yield 'couvert avec du provisoire' => ['2', '1', '1', '0.00', true, true];
        yield 'affecté au-delà du besoin : jamais négatif' => ['2', '4', '0', '0.00', true, false];
        yield 'provisoire insuffisant' => ['4', '1', '1', '2.00', false, false];
    }
}
