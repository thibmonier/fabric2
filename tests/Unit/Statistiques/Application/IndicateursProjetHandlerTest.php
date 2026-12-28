<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application;

use App\Statistiques\Application\IndicateursProjetHandler;
use App\Statistiques\Application\RecalculerFaitsHandler;
use App\Statistiques\Domain\ContratProjet;
use App\Statistiques\Domain\ProjetIntrouvable;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SommesFaits;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Statistiques\ContratsEnMemoire;
use App\Tests\Support\Statistiques\FaitsEnMemoire;
use App\Tests\Support\Statistiques\SourceFaitsEnMemoire;
use PHPUnit\Framework\TestCase;

// US-006 CA-1, CA-2, CA-4 et CA-5 au niveau du cas d'usage ; l'écran et l'API n'ajoutent aucun calcul.
final class IndicateursProjetHandlerTest extends TestCase
{
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';

    private SourceFaitsEnMemoire $source;
    private ContratsEnMemoire $contrats;

    protected function setUp(): void
    {
        $this->source = new SourceFaitsEnMemoire();
        $this->contrats = new ContratsEnMemoire();
    }

    public function testLAtterrissageEstLeConsommePlusLeResteAFaire(): void
    {
        $this->projet('98', '44.5', vendu: '135', budgetRevise: '135');

        $indicateurs = $this->handler()(self::PROJET);

        self::assertSame('98.00', $indicateurs->consommeJours);
        self::assertSame('44.50', $indicateurs->resteAFaireJours);
        self::assertSame('142.50', $indicateurs->atterrissage->valeur);
        self::assertSame('consomme + reste_a_faire', $indicateurs->atterrissage->formule);
        self::assertSame(['consomme' => '98.00', 'reste_a_faire' => '44.50'], $indicateurs->atterrissage->termes);
    }

    public function testLaDeriveEstLAtterrissageMoinsLeBudgetRevise(): void
    {
        $this->projet('98', '44.5', vendu: '120', budgetRevise: '135');

        $indicateurs = $this->handler()(self::PROJET);

        self::assertSame('7.50', $indicateurs->derive->valeur);
        self::assertSame('5.56', $indicateurs->derivePourcentage);
        self::assertSame('atterrissage - budget_revise', $indicateurs->derive->formule);
        self::assertSame(['atterrissage' => '142.50', 'budget_revise' => '135.00'], $indicateurs->derive->termes);
    }

    public function testSansBudgetReviseLaDeriveSeCompareAuVendu(): void
    {
        $this->projet('98', '44.5', vendu: '135', budgetRevise: null);

        $indicateurs = $this->handler()(self::PROJET);

        self::assertSame('135.00', $indicateurs->derive->termes['budget_revise']);
        self::assertSame('7.50', $indicateurs->derive->valeur);
    }

    public function testSansBudgetNiVenduLaDeriveNEstPasCalculee(): void
    {
        $this->projet('98', '44.5', vendu: '0', budgetRevise: null);

        $indicateurs = $this->handler()(self::PROJET);

        self::assertNull($indicateurs->derive->valeur);
        self::assertNull($indicateurs->derivePourcentage);
        self::assertNull($indicateurs->derive->termes['budget_revise']);
    }

    public function testSansResteAFaireSaisiLAtterrissageEtLaDeriveNeSontPasCalcules(): void
    {
        $this->projet('98', null, vendu: '135', budgetRevise: '135');

        $indicateurs = $this->handler()(self::PROJET);

        self::assertNull($indicateurs->resteAFaireJours);
        self::assertNull($indicateurs->atterrissage->valeur);
        self::assertNull($indicateurs->atterrissage->termes['reste_a_faire']);
        self::assertNull($indicateurs->derive->valeur);
        self::assertNull($indicateurs->avancement->valeur);
        self::assertSame('98.00', $indicateurs->consommeJours);
    }

    public function testUnProjetSansTempsAUnConsommeNulEtUnAvancementSansDivisionParZero(): void
    {
        $this->projet('0', '0', vendu: '0', budgetRevise: null);

        $indicateurs = $this->handler()(self::PROJET);

        self::assertSame('0.00', $indicateurs->consommeJours);
        self::assertSame('0.00', $indicateurs->atterrissage->valeur);
        self::assertSame('0.00', $indicateurs->avancement->valeur);
    }

    public function testLeVenduReprendLesJoursDesLotsEtLeMontantDuContrat(): void
    {
        $this->projet('98', '44.5', vendu: '135', budgetRevise: null, montant: '94500.00');

        $indicateurs = $this->handler()(self::PROJET);

        self::assertSame('135.00', $indicateurs->venduJours);
        self::assertSame('94500.00', $indicateurs->venduEuros);
    }

    public function testLeMontantDuContratPeutEtreAbsent(): void
    {
        $this->projet('98', '44.5', vendu: '135', budgetRevise: null);

        self::assertNull($this->handler()(self::PROJET)->venduEuros);
    }

    public function testLIndicateurEstDateDuJourDeLHorloge(): void
    {
        $this->projet('98', '44.5', vendu: '135', budgetRevise: null);

        self::assertSame('2026-12-28', $this->handler()(self::PROJET)->au->format('Y-m-d'));
    }

    public function testUnProjetInconnuEstRefuse(): void
    {
        $this->expectException(ProjetIntrouvable::class);

        $this->handler()(self::PROJET);
    }

    private function projet(string $consomme, ?string $resteAFaire, string $vendu, ?string $budgetRevise, ?string $montant = null): void
    {
        $this->source->avec(self::PROJET, new SommesFaits(Quantite::depuis($consomme), null === $resteAFaire ? null : Quantite::depuis($resteAFaire)));
        $this->contrats->avec(self::PROJET, new ContratProjet(Quantite::depuis($vendu), $montant, null === $budgetRevise ? null : Quantite::depuis($budgetRevise)));
    }

    private function handler(): IndicateursProjetHandler
    {
        return new IndicateursProjetHandler(new RecalculerFaitsHandler($this->source, new FaitsEnMemoire()), $this->contrats, new HorlogeFixe());
    }
}
