<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Presentation;

use App\Statistiques\Application\ChiffresBu\ChiffreBu;
use App\Statistiques\Application\ChiffresBu\PointChiffre;
use App\Statistiques\Domain\NiveauCible;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Presentation\Web\ChiffreBuVue;
use App\Tests\Support\Statistiques\IndicateursStandard;
use PHPUnit\Framework\TestCase;

// US-020 (TASK-278) : ce que la tuile de l'accueil du directeur dit de chaque chiffre, d'après la maquette chiffres-bu.
final class ChiffreBuVueTuileTest extends TestCase
{
    public function testLeTaceDit80VirguleUnPourcentSousLaCibleAvecSonEcartEtLeMoisPrecedent(): void
    {
        $vue = $this->vue('tace', 'pct', '80.1', '85', null, NiveauCible::SousLaCible, ['82.3', '80.1'], 'temps', true);

        self::assertSame('80,1', $vue->nombre());
        self::assertSame('%', $vue->uniteAffichee());
        self::assertSame('Sous la cible de 85 %', $vue->badge());
        self::assertSame('a_surveiller', $vue->etat());
        self::assertSame('Cible 85 % · écart de 4,9 points · décembre : 82,3 %', $vue->note());
    }

    public function testLeCaProduitSeLitEnMilliersDEurosDansSaFourchette(): void
    {
        $vue = $this->vue('ca_produit', 'eur', '258000', '240000', '320000', NiveauCible::DansLaCible, ['301000', '258000'], 'temps', true);

        self::assertSame('258', $vue->nombre());
        self::assertSame('k€', $vue->uniteAffichee());
        self::assertSame('Dans la cible de 240 à 320 k€', $vue->badge());
        self::assertSame('sous_controle', $vue->etat());
        self::assertSame('Mois en cours, à date · décembre : 301 k€', $vue->note());
    }

    public function testUnMoisCloNeDitPasQueLeChiffreEstADate(): void
    {
        $vue = $this->vue('ca_produit', 'eur', '258000', '240000', '320000', NiveauCible::DansLaCible, ['301000', '258000'], 'temps', false);

        self::assertSame('Mois clos · décembre : 301 k€', $vue->note());
    }

    public function testUnChiffreSansCibleLeDitEnToutesLettres(): void
    {
        $vue = $this->vue('marge', 'pct', '21.8', null, null, null, ['22.4', '21.8'], 'temps', true);

        self::assertSame('Sans cible', $vue->badge());
        self::assertSame('neutre', $vue->etat());
        self::assertSame('Sur le CA produit à date · décembre : 22,4 %', $vue->note());
    }

    public function testLaFacturationSeLitEnEurosEntiers(): void
    {
        $vue = $this->vue('facturation', 'eur', '86400', null, null, null, [null, '86400'], 'echeances', true);

        self::assertSame('86 400', $vue->nombre());
        self::assertSame('€', $vue->uniteAffichee());
    }

    public function testLeTjmDitSurQuoiIlEstCalcule(): void
    {
        $vue = $this->vue('tjm_realise', 'eur', '612', null, null, null, ['598', '612'], 'temps', true);

        self::assertSame('CA produit ÷ jours valorisés · décembre : 598 €', $vue->note());
    }

    public function testUnChiffreSansDonneeEstNonDisponibleSansChiffreInvente(): void
    {
        $vue = $this->vue('carnet', 'eur', null, null, null, null, [null, null], 'temps', true);

        self::assertSame('—', $vue->nombre());
        self::assertSame('', $vue->uniteAffichee());
        self::assertSame('Non disponible', $vue->badge());
        self::assertSame('neutre', $vue->etat());
        self::assertTrue($vue->indisponible());
        self::assertSame('Aucune donnée importée pour janvier 2027.', $vue->note());
    }

    public function testUnChiffreMasqueDitMasqueEtJamaisUnMontant(): void
    {
        $vue = new ChiffreBuVue($this->chiffre('marge', 'pct', null, null, null, null, ['22.4', null], 'Masqué : vous n\'avez pas accès aux coûts.'), IndicateursStandard::parCode('marge'), true);

        self::assertSame('Masqué', $vue->badge());
        self::assertSame('Masqué : vous n\'avez pas accès aux coûts.', $vue->note());
        self::assertSame('—', $vue->nombre());
    }

    public function testLesSourcesSeRamenentAEverwinOuFloat(): void
    {
        self::assertSame('everwin', $this->vue('tace', 'pct', '80', '85', null, NiveauCible::SousLaCible, [null, '80'], 'temps', true)->systeme());
        self::assertSame('float', $this->vue('conges', 'pct', '9.8', null, null, null, [null, '9.8'], 'absences', true)->systeme());
    }

    /** @param list<?string> $tendance deux derniers mois : décembre 2026 puis janvier 2027 */
    private function vue(string $code, string $unite, ?string $valeur, ?string $min, ?string $max, ?NiveauCible $niveau, array $tendance, string $source, bool $aDate): ChiffreBuVue
    {
        return new ChiffreBuVue($this->chiffre($code, $unite, $valeur, $min, $max, $niveau, $tendance, null), IndicateursStandard::parCode($code), $aDate);
    }

    /** @param list<?string> $tendance */
    private function chiffre(string $code, string $unite, ?string $valeur, ?string $min, ?string $max, ?NiveauCible $niveau, array $tendance, ?string $masque): ChiffreBu
    {
        $q = static fn(?string $v): ?Quantite => null === $v ? null : Quantite::depuis($v);

        return new ChiffreBu($code, $code, $unite, 'formule', $q($valeur), $q($min), $q($max), $niveau, $masque, null, [new PointChiffre('2026-12', $q($tendance[0])), new PointChiffre('2027-01', $q($tendance[1]))]);
    }
}
