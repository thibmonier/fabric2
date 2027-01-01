<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\AtterrissageTotal;
use App\Statistiques\Domain\DeriveTotale;
use App\Statistiques\Domain\MargesAgregees;
use App\Statistiques\Domain\PointMargeDerive;
use App\Statistiques\Domain\ProjetDashboard;
use App\Statistiques\Domain\ProjetFinance;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\RepartitionSante;
use App\Statistiques\Domain\SanteProjet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-057 (ADR-012, « Dashboard Projets ») : formules pures du dashboard Projets, valeur absente = null, jamais zéro.
final class DashboardProjetsFormulesTest extends TestCase
{
    public function testLAtterrissageTotalNeSommeQueLesProjetsDontLAtterrissageEstCalculableEtCompteLesAutres(): void
    {
        $total = AtterrissageTotal::depuis([
            $this->projet('A', vendu: '320', consomme: '214', reste: '146'),
            $this->projet('B', vendu: '100', consomme: '40', reste: '62'),
            $this->projet('C', vendu: '500', consomme: '10', reste: null),
        ]);

        self::assertSame(['522.00', '420.00', 1], [$total->atterrissage?->enTexte(), $total->vendu?->enTexte(), $total->sansResteAFaire]);
    }

    public function testSansAucunProjetCalculableLAtterrissageTotalEtLaDeriveTotaleSontNulsJamaisZero(): void
    {
        $total = AtterrissageTotal::depuis([$this->projet('C', vendu: '500', consomme: '10', reste: null)]);

        self::assertNull($total->atterrissage);
        self::assertNull($total->vendu);
        self::assertNull(DeriveTotale::pourcentage($total));
        self::assertNull(DeriveTotale::pourcentage(AtterrissageTotal::depuis([])));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function derivesTotales(): iterable
    {
        yield 'dérive positive' => ['3354', '3220', '4.16'];
        yield 'à l\'équilibre' => ['200', '200', '0.00'];
        yield 'en deçà du vendu' => ['95', '100', '-5.00'];
    }

    #[DataProvider('derivesTotales')]
    public function testLaDeriveTotaleEstLaSommeDesAtterrissagesSurLaSommeDesVendusMoinsCentPourCent(string $atterrissage, string $vendu, string $attendu): void
    {
        $total = AtterrissageTotal::depuis([$this->projet('A', vendu: $vendu, consomme: '0', reste: $atterrissage)]);

        self::assertSame($attendu, DeriveTotale::pourcentage($total));
    }

    public function testLaRepartitionCompteChaqueSanteEtLesProjetsNonEvaluesSeulement(): void
    {
        $repartition = RepartitionSante::depuis([
            $this->projet('A', sante: SanteProjet::Critique),
            $this->projet('B', sante: SanteProjet::Critique),
            $this->projet('C', sante: SanteProjet::ASurveiller),
            $this->projet('D', sante: SanteProjet::SousControle),
            $this->projet('E', sante: null),
        ]);

        self::assertSame([2, 1, 1, 1, 5], [$repartition->critiques, $repartition->aSurveiller, $repartition->sousControle, $repartition->nonEvalues, $repartition->total()]);
    }

    public function testLePointDuNuagePlaceLeProjetParDeriveEtMargeEtNExistePasSiUneDesDeuxManque(): void
    {
        $point = PointMargeDerive::depuis($this->projet('A', vendu: '100', consomme: '50', reste: '62.5', montant: '100000', coutConsomme: '30000', coutPrevu: '60000'));

        self::assertSame(['A', '12.50'], [$point?->nom, $point?->derive]);
        self::assertNotNull($point?->marge);
        self::assertNull(PointMargeDerive::depuis($this->projet('B', vendu: '100', consomme: '50', reste: null, montant: '100000', coutConsomme: '30000', coutPrevu: '60000')));
        self::assertNull(PointMargeDerive::depuis($this->projet('C', vendu: '100', consomme: '50', reste: '50', montant: '100000', coutConsomme: null, coutPrevu: '60000')));
    }

    public function testLesMargesAgregeesSontPondereesParLesContratsDesProjetsOuLesDeuxMargesSontCalculables(): void
    {
        // A : contrat 100 000, coût consommé 30 000, reste 50 j sur 50 j consommés = 30 000 → marge 40 % ; vendue 40 %.
        // B : contrat 100 000, coût prévu 50 000 mais aucun coût consommé → exclu des marges.
        $marges = MargesAgregees::depuis([
            $this->projet('A', vendu: '100', consomme: '50', reste: '50', montant: '100000', coutConsomme: '30000', coutPrevu: '60000'),
            $this->projet('B', vendu: '100', consomme: '50', reste: '50', montant: '100000', coutConsomme: null, coutPrevu: '50000'),
        ]);

        self::assertSame(['40.00', '40.00'], [$marges->aTerminaison?->enTexte(), $marges->vendue?->enTexte()]);
        self::assertNull(MargesAgregees::depuis([])->aTerminaison);
    }

    private function projet(string $nom, string $vendu = '100', string $consomme = '0', ?string $reste = '0', ?SanteProjet $sante = SanteProjet::SousControle, string $montant = '100000', ?string $coutConsomme = null, ?string $coutPrevu = null): ProjetDashboard
    {
        return new ProjetDashboard(
            $nom,
            $nom,
            'Client',
            'chef',
            'forfait',
            $sante,
            new ProjetFinance($nom, $nom, 'Client', Quantite::depuis($montant), Quantite::depuis($vendu), null === $coutPrevu ? null : Quantite::depuis($coutPrevu), Quantite::zero(), Quantite::depuis($consomme), null === $reste ? null : Quantite::depuis($reste), null === $coutConsomme ? null : Quantite::depuis($coutConsomme), Quantite::zero(), null),
            null,
        );
    }
}
