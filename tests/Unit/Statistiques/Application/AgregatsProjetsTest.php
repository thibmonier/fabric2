<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application;

use App\Statistiques\Application\AgregatsProjets;
use App\Statistiques\Application\EcartMargeIndicateur;
use App\Statistiques\Application\IndicateurCalcule;
use App\Statistiques\Application\IndicateursProjet;
use PHPUnit\Framework\TestCase;

// US-035 CA-1 et CA-3 : dérive et marge agrégées sur les projets visibles ; un projet masqué ou non calculable est exclu et compté.
final class AgregatsProjetsTest extends TestCase
{
    public function testLaDeriveAgregeeEstLaSommeDesAtterrissagesContreLaSommeDesBudgets(): void
    {
        $agregats = AgregatsProjets::depuis([$this->derive('360', '320'), $this->derive('190', '180')]);

        self::assertSame(2, $agregats->projets);
        self::assertSame('550.00', $agregats->atterrissageJours);
        self::assertSame('500.00', $agregats->budgetJours);
        self::assertSame('10.00', $agregats->derivePourcentage);
        self::assertSame(0, $agregats->projetsSansDerive);
    }

    public function testUnProjetSansDeriveCalculableEstExclu(): void
    {
        $agregats = AgregatsProjets::depuis([$this->derive('110', '100'), $this->derive(null, '100'), $this->derive('90', null)]);

        self::assertSame('110.00', $agregats->atterrissageJours);
        self::assertSame('100.00', $agregats->budgetJours);
        self::assertSame('10.00', $agregats->derivePourcentage);
        self::assertSame(2, $agregats->projetsSansDerive);
    }

    public function testUneDeriveNegativeEstConservee(): void
    {
        self::assertSame('-5.00', AgregatsProjets::depuis([$this->derive('95', '100')])->derivePourcentage);
    }

    public function testSansProjetOuSansBudgetRienNEstCalcule(): void
    {
        $vide = AgregatsProjets::depuis([]);

        self::assertSame(0, $vide->projets);
        self::assertNull($vide->derivePourcentage);
        self::assertNull($vide->atterrissageJours);
        self::assertNull($vide->margeATerminaison);
        self::assertNull($vide->margeVendue);
        self::assertNull($vide->ecartPoints);
        self::assertNull(AgregatsProjets::depuis([$this->derive('10', '0')])->derivePourcentage);
    }

    public function testLaMargeAgregeeEstPondereeParLesMontantsDesContrats(): void
    {
        $agregats = AgregatsProjets::depuis([
            $this->marge('100000', '70000', '24000', '8000', '10000'),
            $this->marge('50000', '40000', '20000', '10000', '0'),
        ]);

        // à terminaison : (58 000 + 20 000) / 150 000 ; vendue : (30 000 + 10 000) / 150 000
        self::assertSame('52.00', $agregats->margeATerminaison);
        self::assertSame('26.67', $agregats->margeVendue);
        self::assertSame('25.33', $agregats->ecartPoints);
        self::assertSame(0, $agregats->projetsMasques);
        self::assertSame(0, $agregats->projetsSansMarge);
    }

    public function testUnProjetAMargeMasqueeEstExcluDeLaMargeEtCompte(): void
    {
        $agregats = AgregatsProjets::depuis([$this->marge('100000', '70000', '24000', '8000', '10000'), $this->masque()]);

        self::assertSame('58.00', $agregats->margeATerminaison);
        self::assertSame('30.00', $agregats->margeVendue);
        self::assertSame(1, $agregats->projetsMasques);
        self::assertSame(0, $agregats->projetsSansMarge);
        self::assertSame(2, $agregats->projets);
    }

    public function testUnProjetSansMargeCalculableEstExcluEtCompteApart(): void
    {
        $agregats = AgregatsProjets::depuis([$this->marge('100000', '70000', '24000', '8000', '10000'), $this->marge(null, null, null, null, null)]);

        self::assertSame('58.00', $agregats->margeATerminaison);
        self::assertSame(0, $agregats->projetsMasques);
        self::assertSame(1, $agregats->projetsSansMarge);
    }

    public function testToutesLesMargesMasqueesNeDonnentAucuneMarge(): void
    {
        $agregats = AgregatsProjets::depuis([$this->masque(), $this->masque()]);

        self::assertNull($agregats->margeATerminaison);
        self::assertNull($agregats->ecartPoints);
        self::assertSame(2, $agregats->projetsMasques);
    }

    private function derive(?string $atterrissage, ?string $budget): IndicateursProjet
    {
        return $this->indicateurs(['atterrissage' => $atterrissage, 'budget_revise' => $budget], null, null);
    }

    private function marge(?string $montant, ?string $coutPrevu, ?string $coutConsomme, ?string $coutResteAFaire, ?string $achats): IndicateursProjet
    {
        $calculable = null !== $montant;

        return $this->indicateurs(
            ['atterrissage' => null, 'budget_revise' => null],
            new IndicateurCalcule('vendue', ['montant_contrat' => $montant, 'cout_prevu' => $coutPrevu], $calculable ? '1.00' : null),
            new IndicateurCalcule('terminaison', ['montant_contrat' => $montant, 'cout_consomme' => $coutConsomme, 'cout_reste_a_faire' => $coutResteAFaire, 'achats' => $achats], $calculable ? '1.00' : null),
        );
    }

    private function masque(): IndicateursProjet
    {
        return $this->indicateurs(
            ['atterrissage' => null, 'budget_revise' => null],
            new IndicateurCalcule('vendue', ['montant_contrat' => '100000.00', 'cout_prevu' => '70000.00'], '30.00'),
            new IndicateurCalcule('terminaison', ['montant_contrat' => null, 'cout_consomme' => null, 'cout_reste_a_faire' => null, 'achats' => null], null, 'Masqué : test'),
        );
    }

    /** @param array<string, ?string> $termesDerive */
    private function indicateurs(array $termesDerive, ?IndicateurCalcule $vendue, ?IndicateurCalcule $terminaison): IndicateursProjet
    {
        $vide = new IndicateurCalcule('x', [], null);

        return new IndicateursProjet('p', new \DateTimeImmutable('2026-12-28'), '0.00', null, '0.00', null, $vide, new IndicateurCalcule('derive', $termesDerive, null), null, $vide, $vendue ?? $vide, $terminaison ?? $vide, new EcartMargeIndicateur(null, 'non_calculable', 'x'));
    }
}
