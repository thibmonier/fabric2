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

    // Audit sécurité s9 : une coordonnée ou un lien saisi dans une note ne part jamais chez le fournisseur.
    public function testLesAdressesEmailLesUrlEtLesTelephonesSontMasques(): void
    {
        $texte = $this->pseudonymiseur->appliquer('Écrire à jean.dupont+x@client.example, voir https://wiki.client.example/p?id=7 ou www.client.example, tél. 06 12 34 56 78 ou +33 1 23 45 67 89');

        self::assertStringNotContainsString('@', $texte);
        self::assertStringNotContainsString('client.example', $texte);
        self::assertStringNotContainsString('http', $texte);
        self::assertSame(0, preg_match('/\d/', $texte));
        self::assertSame(1, substr_count($texte, '[e-mail]'));
        self::assertSame(2, substr_count($texte, '[lien]'));
        self::assertSame(2, substr_count($texte, '[téléphone]'));
    }

    public function testSansPersonneConnueSeulsLesChiffresSontMasques(): void
    {
        self::assertSame('Livraison [nombre] jours', (new Pseudonymiseur([]))->appliquer('Livraison 3 jours'));
    }

    public function testRestituerRemplaceLesCodesParLesNomsAffichesSansConfondreCol1EtCol10(): void
    {
        $noms = [];
        foreach (range(1, 10) as $i) {
            $noms['Personne Numero' . $i] = 'COL' . $i;
        }
        $pseudonymiseur = new Pseudonymiseur($noms + ['Atlas Refonte' => 'PROJET', 'Banque Horizon' => 'CLIENT']);

        self::assertSame(
            'Personne Numero10 et Personne Numero1 suivent Atlas Refonte chez Banque Horizon, [nombre] jours',
            $pseudonymiseur->restituer('COL10 et COL1 suivent PROJET chez CLIENT, [nombre] jours'),
        );
    }

    public function testRestituerNeTouchePasUnMotQuiContientUnCodeEtNeRemplacePasDeuxFois(): void
    {
        $pseudonymiseur = new Pseudonymiseur(['Alice Martin' => 'COL1', 'Bob Colin' => 'COL2']);

        self::assertSame('COL12 et Alice Martin', $pseudonymiseur->restituer('COL12 et COL1'));
        self::assertSame('Bob Colin', $pseudonymiseur->restituer('COL2'));
    }

    public function testRestituerSansCodeConnuRendLeTexteTelQuel(): void
    {
        self::assertSame('Rien à restituer', (new Pseudonymiseur([]))->restituer('Rien à restituer'));
    }
}
