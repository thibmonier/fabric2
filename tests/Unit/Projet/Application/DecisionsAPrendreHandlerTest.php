<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\Accueil\SyntheseProjets;
use App\Projet\Application\Arbitrage\ArbitragesOuvertsHandler;
use App\Projet\Application\DecisionsAPrendre\DecisionsAPrendreHandler;
use App\Projet\Application\DecisionsAPrendre\NatureDecision;
use App\Projet\Application\ListerProjets\ProjetListe;
use App\Projet\Domain\Arbitrage;
use App\Projet\Domain\Axe;
use App\Projet\Domain\Cotation;
use App\Projet\Domain\Cotations;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\Statut;
use App\Projet\Domain\StatutCalcule;
use App\Projet\Domain\StatutGlobal;
use App\Statistiques\Application\AgregatsProjets;
use App\Statistiques\Application\EcartMargeIndicateur;
use App\Statistiques\Application\IndicateurCalcule;
use App\Statistiques\Application\IndicateursProjet;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\ArbitragesEnMemoire;
use App\Tests\Support\Projet\PointsHebdoEnMemoire;
use PHPUnit\Framework\TestCase;

// US-018 : un projet rouge est toujours une décision ; un orange analysé reste « à surveiller » ; une demande d'arbitrage ouverte est une décision.
final class DecisionsAPrendreHandlerTest extends TestCase
{
    private ArbitragesEnMemoire $arbitrages;
    private PointsHebdoEnMemoire $points;

    protected function setUp(): void
    {
        $this->arbitrages = new ArbitragesEnMemoire();
        $this->points = new PointsHebdoEnMemoire();
    }

    // CA-1 : chiffres, cause, options et échéance sont portés par chaque décision.
    public function testUnRougeAvecArbitrageOuvertPorteLesChiffresLaCauseLesOptionsEtLEcheance(): void
    {
        $this->arbitrages->avecProjet('a', 'Portail', 'Armor');
        $this->arbitrages->ajouter($this->arbitrage('arb-1', 'a', 'Réduire la recette ?', ['Réduire', 'Conserver'], '2027-01-14'));

        $decisions = $this->decisions([$this->ligne('a', 'Portail', StatutCalcule::Rouge, '12.50')]);

        self::assertCount(1, $decisions->decisions);
        $d = $decisions->decisions[0];
        self::assertSame(NatureDecision::Arbitrage, $d->nature);
        self::assertSame(['a', 'Portail', '12.50', true], [$d->projetId, $d->projetNom, $d->derivePourcentage, $d->critique]);
        self::assertSame(['Réduire la recette ?', ['Réduire', 'Conserver'], 'arb-1'], [$d->cause, $d->options, $d->arbitrageId]);
        self::assertSame('2027-01-14', $d->echeance?->format('Y-m-d'));
        self::assertSame([1, 1, 1], [$decisions->projetsCritiques, $decisions->projets, $decisions->arbitragesOuverts]);
    }

    // CA-4 : un rouge sans point de la semaine n'a ni cause ni option, et le dit.
    public function testUnRougeSansPointDeLaSemaineEstSansAnalyse(): void
    {
        $d = $this->decisions([$this->ligne('a', 'Portail', StatutCalcule::Rouge, '12.50', true)])->decisions[0];

        self::assertSame(NatureDecision::SansAnalyse, $d->nature);
        self::assertNull($d->cause);
        self::assertSame([], $d->options);
        self::assertNull($d->echeance);
    }

    public function testUnRougeAnalyseReprendLaSyntheseDuPointDeLaSemaine(): void
    {
        $this->points->points[] = $this->point('a', 'Recette plus longue que prévu.');

        $d = $this->decisions([$this->ligne('a', 'Portail', StatutCalcule::Rouge, '12.50')])->decisions[0];

        self::assertSame(NatureDecision::Analyse, $d->nature);
        self::assertSame('Recette plus longue que prévu.', $d->cause);
    }

    // CA-2 : un orange analysé n'est pas une décision, il reste à surveiller.
    public function testUnOrangeAnalyseResteASurveillerSansDecision(): void
    {
        $this->points->points[] = $this->point('b', 'Sous surveillance.');

        $decisions = $this->decisions([$this->ligne('b', 'Intranet', StatutCalcule::Orange, '6.00'), $this->ligne('c', 'TMA', StatutCalcule::Vert, '0.00')]);

        self::assertSame([], $decisions->decisions);
        self::assertSame(['Intranet'], array_map(static fn($p): string => $p->nom, $decisions->aSurveiller));
        self::assertSame(0, $decisions->aRelancer);
        self::assertSame(2, $decisions->projets);
    }

    public function testUnOrangeSansPointDeLaSemaineEstARelancerNonARegarder(): void
    {
        $decisions = $this->decisions([$this->ligne('b', 'Intranet', StatutCalcule::Orange, '6.00')]);

        self::assertSame([], $decisions->aSurveiller);
        self::assertSame(1, $decisions->aRelancer);
    }

    // CA-3 : un arbitrage ouvert d'un projet non critique est une décision avec l'accès à sa réponse.
    public function testUnArbitrageOuvertHorsProjetCritiqueEstUneDecisionDistincte(): void
    {
        $this->arbitrages->avecProjet('b', 'Intranet', 'Valmer');
        $this->arbitrages->ajouter($this->arbitrage('arb-2', 'b', 'Décaler la bêta ?', ['Oui', 'Non'], '2027-01-04'));

        $decisions = $this->decisions([$this->ligne('b', 'Intranet', StatutCalcule::Orange, '6.00')]);

        $d = $decisions->decisions[0];
        self::assertSame([NatureDecision::Arbitrage, false, StatutCalcule::Orange, 'arb-2'], [$d->nature, $d->critique, $d->sante, $d->arbitrageId]);
        self::assertTrue($d->enRetard);
        self::assertSame([0, 1], [$decisions->projetsCritiques, $decisions->arbitragesOuverts]);
    }

    public function testUnSecondArbitrageDuMemeProjetCritiqueResteUneDecision(): void
    {
        $this->arbitrages->avecProjet('a', 'Portail', 'Armor');
        $this->arbitrages->ajouter($this->arbitrage('arb-1', 'a', 'Première ?', ['A', 'B'], '2027-01-14'));
        $this->arbitrages->ajouter($this->arbitrage('arb-2', 'a', 'Seconde ?', ['A', 'B'], '2027-01-20'));

        $decisions = $this->decisions([$this->ligne('a', 'Portail', StatutCalcule::Rouge, '12.50')]);

        self::assertSame(['arb-1', 'arb-2'], array_map(static fn($d): ?string => $d->arbitrageId, $decisions->decisions));
        self::assertSame([true, true], array_map(static fn($d): bool => $d->critique, $decisions->decisions));
    }

    public function testLesProjetsCritiquesViennentAvantLesArbitragesHorsCritique(): void
    {
        $this->arbitrages->avecProjet('b', 'Intranet', 'Valmer');
        $this->arbitrages->ajouter($this->arbitrage('arb-2', 'b', 'Décaler ?', ['Oui', 'Non'], '2027-01-04'));

        $decisions = $this->decisions([$this->ligne('a', 'Portail', StatutCalcule::Rouge, '12.50', true), $this->ligne('b', 'Intranet', StatutCalcule::Orange, '6.00')]);

        self::assertSame(['a', 'b'], array_map(static fn($d): string => $d->projetId, $decisions->decisions));
    }

    // Une seule lecture des points pour tous les projets, jamais une requête par projet (≤ 15 requêtes pour l'accueil).
    public function testLesPointsDeLaSemaineSontLusEnUneSeuleFoisPourTousLesProjets(): void
    {
        $this->decisions([$this->ligne('a', 'A', StatutCalcule::Rouge, '12.50'), $this->ligne('b', 'B', StatutCalcule::Rouge, '11.00'), $this->ligne('c', 'C', StatutCalcule::Orange, '6.00')]);

        self::assertSame(1, $this->points->lecturesGroupees);
    }

    public function testSansProjetCritiqueNiArbitrageIlNYADeDecision(): void
    {
        $decisions = $this->decisions([$this->ligne('c', 'TMA', StatutCalcule::Vert, '0.00'), $this->ligne('d', 'Jamais évalué', null, null)]);

        self::assertSame([], $decisions->decisions);
        self::assertSame([0, 2], [$decisions->projetsCritiques, $decisions->projets]);
    }

    // US-041 CA-3 : « Cette semaine » est l'atterrissage d'aujourd'hui moins celui du dimanche précédent, signé ; « 8 semaines » reprend la courbe de la liste.
    public function testUneDecisionPorteLaVariationSigneeDeLaSemaineEtLaTendanceDeLaListe(): void
    {
        $tendance = ['70.00', '71.00', '72.00', '73.00', '74.00', '75.00', '80.00', '77.50'];

        $d = $this->decisions([$this->ligne('a', 'Portail', StatutCalcule::Rouge, '12.50', false, $tendance)])->decisions[0];

        self::assertSame('-2.50', $d->variationSemaineJours);
        self::assertSame($tendance, $d->tendance);
        self::assertSame('100.00', $d->venduJours);
    }

    public function testUneVariationNulleResteUnZeroConnuEtNonUneAbsence(): void
    {
        $d = $this->decisions([$this->ligne('a', 'Portail', StatutCalcule::Rouge, '12.50', false, ['1.00', '1.00', '1.00', '1.00', '1.00', '1.00', '5.00', '5.00'])])->decisions[0];

        self::assertSame('0.00', $d->variationSemaineJours);
    }

    // US-041 CA-4 : sans historique, ni variation ni tendance inventées.
    public function testSansHistoriqueLaVariationEstNulleJamaisZero(): void
    {
        $sansHistorique = $this->decisions([$this->ligne('a', 'Portail', StatutCalcule::Rouge, '12.50')])->decisions[0];
        $dimancheManquant = $this->decisions([$this->ligne('a', 'Portail', StatutCalcule::Rouge, '12.50', false, [null, null, null, null, null, null, null, '77.50'])])->decisions[0];

        self::assertNull($sansHistorique->variationSemaineJours);
        self::assertSame([], $sansHistorique->tendance);
        self::assertNull($dimancheManquant->variationSemaineJours);
    }

    public function testUnArbitrageHorsProjetCritiquePorteAussiLaVariationDeSonProjet(): void
    {
        $this->arbitrages->avecProjet('b', 'Intranet', 'Valmer');
        $this->arbitrages->ajouter($this->arbitrage('arb-2', 'b', 'Décaler ?', ['Oui', 'Non'], '2027-01-04'));

        $d = $this->decisions([$this->ligne('b', 'Intranet', StatutCalcule::Orange, '6.00', false, [null, null, null, null, null, null, '10.00', '12.00'])])->decisions[0];

        self::assertSame('2.00', $d->variationSemaineJours);
    }

    /** @param list<ProjetListe> $lignes */
    private function decisions(array $lignes): \App\Projet\Application\DecisionsAPrendre\DecisionsAPrendre
    {
        $horloge = new HorlogeFixe(new \DateTimeImmutable('2027-01-06T10:00:00+01:00'));
        $synthese = new SyntheseProjets($lignes, AgregatsProjets::depuis(array_map(static fn(ProjetListe $l): IndicateursProjet => $l->indicateurs, $lignes)));

        return (new DecisionsAPrendreHandler($this->points, $horloge))($synthese, (new ArbitragesOuvertsHandler($this->arbitrages, $horloge))());
    }

    /** @param list<?string> $tendance */
    private function ligne(string $id, string $nom, ?StatutCalcule $sante, ?string $derive, bool $sansAnalyse = false, array $tendance = []): ProjetListe
    {
        $vide = new IndicateurCalcule('', [], null);
        $indicateurs = new IndicateursProjet($id, new \DateTimeImmutable('2027-01-06'), '100.00', null, '100.00', null, $vide, $vide, $derive, $vide, $vide, $vide, new EcartMargeIndicateur(null, 'inconnu', ''));

        return new ProjetListe(new ProjetConsomme($id, strtoupper($id), $nom, 'Client', 'forfait', 'camille-cp', '100.00'), $indicateurs, $sante, $sansAnalyse, $tendance);
    }

    /** @param list<string> $options */
    private function arbitrage(string $id, string $projet, string $cause, array $options, string $echeance): Arbitrage
    {
        return Arbitrage::demander($id, $projet, $cause, $options, new \DateTimeImmutable($echeance), 'camille-cp', new \DateTimeImmutable('2027-01-04T09:00:00+01:00'));
    }

    private function point(string $projetId, string $synthese): PointHebdo
    {
        $lundi = PointHebdo::lundiDe(new \DateTimeImmutable('2027-01-06T10:00:00+01:00'));
        $cotations = Cotations::depuis(array_map(static fn(Axe $axe): Cotation => Cotation::depuis($axe->value, 'vert', 'stable'), Axe::cases()));

        return new PointHebdo('pt-' . $projetId, $projetId, $lundi, $synthese, StatutGlobal::releve(Statut::Rouge, Statut::Rouge, null), $cotations, null, null, null, null, 'camille-cp', $lundi);
    }
}
