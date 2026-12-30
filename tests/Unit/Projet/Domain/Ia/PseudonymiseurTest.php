<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain\Ia;

use App\Projet\Domain\Ia\Pseudonymiseur;
use PHPUnit\Framework\TestCase;

// US-025 CA-3 : le texte envoyé contient le code d'une personne, jamais son nom, et aucun chiffre.
final class PseudonymiseurTest extends TestCase
{
    private Pseudonymiseur $pseudonymiseur;

    protected function setUp(): void
    {
        $this->pseudonymiseur = new Pseudonymiseur(['Alice Martin' => 'amartin', 'Zoé Lefèvre' => 'zlefevre']);
    }

    public function testLeNomCompletEstRemplaceParLeCode(): void
    {
        self::assertSame('amartin attend la recette', $this->pseudonymiseur->appliquer('Alice Martin attend la recette'));
    }

    public function testLePrenomSeulEtLeNomSeulSontRemplacesSansTenirCompteDeLaCasse(): void
    {
        self::assertSame('amartin et amartin sont absentes', $this->pseudonymiseur->appliquer('alice et MARTIN sont absentes'));
    }

    public function testLesAccentsSontPris(): void
    {
        self::assertSame('zlefevre relit', $this->pseudonymiseur->appliquer('Zoé Lefèvre relit'));
    }

    public function testUnMotQuiContientUnPrenomNEstPasTouche(): void
    {
        self::assertSame('Alicante', $this->pseudonymiseur->appliquer('Alicante'));
    }

    public function testLesSuitesDeChiffresSontMasquees(): void
    {
        $texte = $this->pseudonymiseur->appliquer('Dérive de 12,5 jours, soit 140 k€ au 30/12');

        self::assertSame(0, preg_match('/\d/', $texte));
        self::assertStringContainsString('[nombre]', $texte);
    }

    public function testSansPersonneConnueSeulsLesChiffresSontMasques(): void
    {
        self::assertSame('Livraison [nombre] jours', (new Pseudonymiseur([]))->appliquer('Livraison 3 jours'));
    }
}
