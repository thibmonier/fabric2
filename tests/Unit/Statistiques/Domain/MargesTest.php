<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\CoutResteAFaire;
use App\Statistiques\Domain\EcartMarge;
use App\Statistiques\Domain\MargeATerminaison;
use App\Statistiques\Domain\MargeVendue;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\StatutEcart;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Formules du CDC §10 (US-008, NFR-020) : marge vendue, marge à terminaison, écart et valorisation du reste à faire. 100 % couvertes.
final class MargesTest extends TestCase
{
    public function testUs045LeMontantDeLaMargeATerminaisonEstEnEuros(): void
    {
        // 100 000 − 24 000 − 8 000 − 10 000 = 58 000 €
        self::assertSame('58000.00', MargeATerminaison::montant(self::q('100000'), self::q('24000'), self::q('8000'), self::q('10000'))?->enTexte());
    }

    public function testUs045LeMontantEstAbsentSiUnTermeManqueJamaisZero(): void
    {
        self::assertNull(MargeATerminaison::montant(self::q('100000'), self::q('24000'), null, self::q('0')));
        self::assertNull(MargeATerminaison::montant(null, self::q('24000'), self::q('8000'), self::q('0')));
        self::assertNull(MargeATerminaison::montant(self::q('100000'), null, self::q('8000'), self::q('0')));
    }

    public function testLaMargeVendueEstLeMontantMoinsLeCoutPrevuSurLeMontant(): void
    {
        // (94 500 − 66 150) / 94 500 = 30 %
        self::assertSame('30.00', MargeVendue::pourcentage(self::q('94500'), self::q('66150'))?->enTexte());
    }

    public function testLaMargeVendueSArronditAuCentieme(): void
    {
        // (100 − 66,67) / 100 = 33,33 % ; (3 − 1) / 3 = 66,666… % → 66,67
        self::assertSame('33.33', MargeVendue::pourcentage(self::q('100'), self::q('66.67'))?->enTexte());
        self::assertSame('66.67', MargeVendue::pourcentage(self::q('3'), self::q('1'))?->enTexte());
    }

    public function testLaMargeVendueNegativeEstUneMargeNegative(): void
    {
        self::assertSame('-20.00', MargeVendue::pourcentage(self::q('100'), self::q('120'))?->enTexte());
    }

    /** @return iterable<string, array{?Quantite, ?Quantite}> */
    public static function margesVendueNonCalculables(): iterable
    {
        yield 'sans montant de contrat' => [null, self::q('10')];
        yield 'montant de contrat nul (pas de division par zéro)' => [Quantite::zero(), self::q('10')];
        yield 'sans coût prévu' => [self::q('100'), null];
    }

    #[DataProvider('margesVendueNonCalculables')]
    public function testLaMargeVendueNEstPasCalculableSansBaseDeCalcul(?Quantite $montant, ?Quantite $coutPrevu): void
    {
        self::assertNull(MargeVendue::pourcentage($montant, $coutPrevu));
    }

    public function testLaMargeATerminaisonRetireConsommeResteAFaireEtAchats(): void
    {
        // (100 000 − 40 000 − 20 000 − 10 000) / 100 000 = 30 %
        $marge = MargeATerminaison::pourcentage(self::q('100000'), self::q('40000'), self::q('20000'), self::q('10000'));

        self::assertSame('30.00', $marge?->enTexte());
    }

    public function testChaqueTermeDeLaMargeATerminaisonPeseSurLeResultat(): void
    {
        self::assertSame('90.00', MargeATerminaison::pourcentage(self::q('100'), self::q('10'), Quantite::zero(), Quantite::zero())?->enTexte());
        self::assertSame('80.00', MargeATerminaison::pourcentage(self::q('100'), Quantite::zero(), self::q('20'), Quantite::zero())?->enTexte());
        self::assertSame('70.00', MargeATerminaison::pourcentage(self::q('100'), Quantite::zero(), Quantite::zero(), self::q('30'))?->enTexte());
    }

    public function testLaMargeATerminaisonPeutEtreNegativeEtSArrondit(): void
    {
        self::assertSame('-50.00', MargeATerminaison::pourcentage(self::q('100'), self::q('100'), self::q('50'), Quantite::zero())?->enTexte());
        self::assertSame('66.67', MargeATerminaison::pourcentage(self::q('3'), self::q('1'), Quantite::zero(), Quantite::zero())?->enTexte());
    }

    /** @return iterable<string, array{?Quantite, ?Quantite, ?Quantite}> */
    public static function margesATerminaisonNonCalculables(): iterable
    {
        yield 'sans montant de contrat' => [null, self::q('1'), self::q('1')];
        yield 'montant de contrat nul (pas de division par zéro)' => [Quantite::zero(), self::q('1'), self::q('1')];
        yield 'sans coût du consommé' => [self::q('100'), null, self::q('1')];
        yield 'sans coût du reste à faire' => [self::q('100'), self::q('1'), null];
    }

    #[DataProvider('margesATerminaisonNonCalculables')]
    public function testLaMargeATerminaisonNEstPasCalculableSansBaseDeCalcul(?Quantite $montant, ?Quantite $consomme, ?Quantite $resteAFaire): void
    {
        self::assertNull(MargeATerminaison::pourcentage($montant, $consomme, $resteAFaire, Quantite::zero()));
    }

    public function testLEcartEstLaMargeVendueMoinsLaMargeATerminaisonEnPoints(): void
    {
        $ecart = EcartMarge::entre(self::q('30'), self::q('22'), self::q('5'));

        self::assertSame('8.00', $ecart?->points->enTexte());
        self::assertSame(StatutEcart::Rouge, $ecart->statut);
    }

    /** @return iterable<string, array{string, string, string, StatutEcart}> */
    public static function ecarts(): iterable
    {
        yield 'au-delà du seuil' => ['30', '24.99', '5', StatutEcart::Rouge];
        yield 'au seuil exactement : pas encore rouge' => ['30', '25', '5', StatutEcart::Normal];
        yield 'sous le seuil' => ['30', '28', '5', StatutEcart::Normal];
        yield 'marge à terminaison au-dessus de la vendue' => ['30', '35', '5', StatutEcart::Normal];
        yield 'écart négatif important : jamais rouge' => ['10', '60', '5', StatutEcart::Normal];
    }

    #[DataProvider('ecarts')]
    public function testLEcartEstRougeAuDelaDuSeuilSeulement(string $vendue, string $terminaison, string $seuil, StatutEcart $attendu): void
    {
        self::assertSame($attendu, EcartMarge::entre(self::q($vendue), self::q($terminaison), self::q($seuil))?->statut);
    }

    public function testLEcartNEstPasCalculableSiUneDesDeuxMargesLEst(): void
    {
        self::assertNull(EcartMarge::entre(null, self::q('20'), self::q('5')));
        self::assertNull(EcartMarge::entre(self::q('20'), null, self::q('5')));
    }

    public function testChaqueStatutDEcartAUnLibelleEnToutesLettres(): void
    {
        self::assertSame('Rouge : la marge à terminaison est trop sous la marge vendue', StatutEcart::Rouge->libelle());
        self::assertSame('Normal : écart de marge dans la limite', StatutEcart::Normal->libelle());
    }

    public function testLeResteAFaireEstValoriseAuCoutMoyenDuConsomme(): void
    {
        // 40 000 € pour 100 j → 400 €/j ; 20 j de reste à faire → 8 000 €
        self::assertSame('8000.00', CoutResteAFaire::valoriser(self::q('20'), self::q('40000'), self::q('100'))?->enTexte());
    }

    public function testSansJourConsommeLeResteAFaireNePeutPasEtreValorise(): void
    {
        self::assertNull(CoutResteAFaire::valoriser(self::q('20'), self::q('0'), Quantite::zero()));
    }

    public function testSansResteAFaireOuSansCoutLeResteAFaireNEstPasValorise(): void
    {
        self::assertNull(CoutResteAFaire::valoriser(null, self::q('40000'), self::q('100')));
        self::assertNull(CoutResteAFaire::valoriser(self::q('20'), null, self::q('100')));
    }

    private static function q(string $texte): Quantite
    {
        return Quantite::depuis($texte);
    }
}
