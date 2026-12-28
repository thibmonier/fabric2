<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application;

use App\Statistiques\Application\IndicateursProjetHandler;
use App\Statistiques\Application\RecalculerFaitsHandler;
use App\Acces\Domain\Role;
use App\Statistiques\Application\StatutIndicateur;
use App\Statistiques\Domain\ContratProjet;
use App\Statistiques\Domain\CoutConsomme;
use App\Statistiques\Domain\StatutEcart;
use App\Statistiques\Domain\ProjetIntrouvable;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SommesFaits;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Statistiques\ContratsEnMemoire;
use App\Tests\Support\Statistiques\CoutsEnMemoire;
use App\Tests\Support\Statistiques\MasquageEnMemoire;
use App\Tests\Support\Statistiques\FaitsEnMemoire;
use App\Tests\Support\Statistiques\SourceFaitsEnMemoire;
use PHPUnit\Framework\TestCase;

// US-006 CA-1, CA-2, CA-4 et CA-5 au niveau du cas d'usage ; l'écran et l'API n'ajoutent aucun calcul.
final class IndicateursProjetHandlerTest extends TestCase
{
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';

    private SourceFaitsEnMemoire $source;
    private ContratsEnMemoire $contrats;
    private CoutsEnMemoire $couts;

    protected function setUp(): void
    {
        $this->source = new SourceFaitsEnMemoire();
        $this->contrats = new ContratsEnMemoire();
        $this->couts = new CoutsEnMemoire();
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

    private function handler(Role $role = Role::Directeur): IndicateursProjetHandler
    {
        return new IndicateursProjetHandler(new RecalculerFaitsHandler($this->source, new FaitsEnMemoire()), $this->contrats, $this->couts, new MasquageEnMemoire($role), new HorlogeFixe(), '5.00');
    }

    // Projet de 100 000 € vendu à 70 000 € de coût prévu ; 40 000 € consommés pour 100 j (400 €/j) par $personnes personnes.
    private function projetAvecMarges(int $personnes, ?string $resteAFaire = '20', ?string $montant = '100000', string $achats = '10000', string $coutConsomme = '40000'): void
    {
        $this->source->avec(self::PROJET, new SommesFaits(Quantite::depuis('100'), null === $resteAFaire ? null : Quantite::depuis($resteAFaire)));
        $this->contrats->avec(self::PROJET, new ContratProjet(Quantite::depuis('135'), $montant, null, Quantite::depuis('70000'), Quantite::depuis($achats)));
        $this->couts->avec(self::PROJET, new CoutConsomme(Quantite::depuis($coutConsomme), $personnes));
    }

    public function testLesDeuxMargesSontCalculeesAvecLeurFormuleEtLeursTermes(): void
    {
        $this->projetAvecMarges(6);

        $indicateurs = $this->handler()(self::PROJET);

        // vendue : (100 000 − 70 000) / 100 000 ; à terminaison : (100 000 − 40 000 − 8 000 − 10 000) / 100 000
        self::assertSame('30.00', $indicateurs->margeVendue->valeur);
        self::assertSame('(montant_contrat - cout_prevu) / montant_contrat', $indicateurs->margeVendue->formule);
        self::assertSame(['montant_contrat' => '100000.00', 'cout_prevu' => '70000.00'], $indicateurs->margeVendue->termes);
        self::assertSame('42.00', $indicateurs->margeATerminaison->valeur);
        self::assertSame('(montant_contrat - cout_consomme - cout_reste_a_faire - achats) / montant_contrat', $indicateurs->margeATerminaison->formule);
        self::assertSame(
            ['montant_contrat' => '100000.00', 'cout_consomme' => '40000.00', 'cout_reste_a_faire' => '8000.00', 'achats' => '10000.00'],
            $indicateurs->margeATerminaison->termes,
        );
        self::assertSame(StatutIndicateur::Calcule, $indicateurs->margeVendue->statut());
        self::assertSame(StatutIndicateur::Calcule, $indicateurs->margeATerminaison->statut());
        self::assertNull($indicateurs->margeATerminaison->raisonMasquage);
    }

    public function testDesAchatsAbsentsValentZero(): void
    {
        $this->projetAvecMarges(6);
        $this->contrats->avec(self::PROJET, new ContratProjet(Quantite::depuis('135'), '100000', null, Quantite::depuis('70000'), null));

        $indicateurs = $this->handler()(self::PROJET);

        self::assertSame('52.00', $indicateurs->margeATerminaison->valeur);
        self::assertSame('0.00', $indicateurs->margeATerminaison->termes['achats']);
    }

    public function testUnEcartDeMargeAuDelaDuSeuilEstRougeAvecSonLibelle(): void
    {
        // à terminaison : (100 000 − 50 000 − 10 000 − 20 000) / 100 000 = 20 % contre 30 % vendue : 10 points sous
        $this->projetAvecMarges(6, achats: '20000', coutConsomme: '50000');

        $indicateurs = $this->handler()(self::PROJET);

        self::assertSame('20.00', $indicateurs->margeATerminaison->valeur);
        self::assertSame('10.00', $indicateurs->ecartMarge->points);
        self::assertSame('rouge', $indicateurs->ecartMarge->statut);
        self::assertSame(StatutEcart::Rouge->libelle(), $indicateurs->ecartMarge->libelle);
    }

    public function testUneMargeATerminaisonAuDessusDeLaVendueNEstPasUnEcartRouge(): void
    {
        $this->projetAvecMarges(6);

        $indicateurs = $this->handler()(self::PROJET);

        self::assertSame('-12.00', $indicateurs->ecartMarge->points);
        self::assertSame('normal', $indicateurs->ecartMarge->statut);
        self::assertSame(StatutEcart::Normal->libelle(), $indicateurs->ecartMarge->libelle);
    }

    public function testSansMontantDeContratLesMargesSontNonCalculablesSansDivisionParZero(): void
    {
        $this->projetAvecMarges(6, montant: null);

        $indicateurs = $this->handler()(self::PROJET);

        foreach ([$indicateurs->margeVendue, $indicateurs->margeATerminaison] as $marge) {
            self::assertNull($marge->valeur);
            self::assertSame(StatutIndicateur::NonCalculable, $marge->statut());
        }
        self::assertNull($indicateurs->ecartMarge->points);
        self::assertSame('non_calculable', $indicateurs->ecartMarge->statut);
        self::assertSame('Écart non calculable : une des deux marges n\'est pas calculable.', $indicateurs->ecartMarge->libelle);
    }

    public function testUnMontantDeContratNulEstNonCalculable(): void
    {
        $this->projetAvecMarges(6, montant: '0');

        self::assertSame(StatutIndicateur::NonCalculable, $this->handler()(self::PROJET)->margeVendue->statut());
    }

    public function testSansResteAFaireSaisiLaMargeATerminaisonNEstPasCalculableMaisLaVendueLEst(): void
    {
        $this->projetAvecMarges(6, resteAFaire: null);

        $indicateurs = $this->handler()(self::PROJET);

        self::assertSame('30.00', $indicateurs->margeVendue->valeur);
        self::assertNull($indicateurs->margeATerminaison->valeur);
        self::assertSame('40000.00', $indicateurs->margeATerminaison->termes['cout_consomme']);
        self::assertNull($indicateurs->margeATerminaison->termes['cout_reste_a_faire']);
    }

    public function testSansTarifLeCoutDuConsommeEstInconnuEtLaMargeATerminaisonNonCalculable(): void
    {
        $this->projetAvecMarges(6);
        $this->couts->avec(self::PROJET, new CoutConsomme(null, 6));

        self::assertSame(StatutIndicateur::NonCalculable, $this->handler()(self::PROJET)->margeATerminaison->statut());
    }

    public function testLeChefDeProjetVoitLesMargesSurSixPersonnes(): void
    {
        $this->projetAvecMarges(6);

        $indicateurs = $this->handler(Role::ChefDeProjet)(self::PROJET);

        self::assertSame('30.00', $indicateurs->margeVendue->valeur);
        self::assertSame('42.00', $indicateurs->margeATerminaison->valeur);
        self::assertSame('40000.00', $indicateurs->margeATerminaison->termes['cout_consomme']);
    }

    public function testSurDeuxPersonnesLeCoutEtLaMargeATerminaisonSontMasquesPourLeChefDeProjet(): void
    {
        $this->projetAvecMarges(2);

        $indicateurs = $this->handler(Role::ChefDeProjet)(self::PROJET);

        $marge = $indicateurs->margeATerminaison;
        self::assertNull($marge->valeur);
        self::assertSame(StatutIndicateur::Masque, $marge->statut());
        self::assertSame('Masqué : moins de 3 personnes dans le consommé, le coût révélerait celui d\'une personne.', $marge->raisonMasquage);
        self::assertSame([null, null, null, null], array_values($marge->termes));
        self::assertSame(['montant_contrat', 'cout_consomme', 'cout_reste_a_faire', 'achats'], array_keys($marge->termes));
        self::assertNull($indicateurs->ecartMarge->points);
        self::assertSame('masque', $indicateurs->ecartMarge->statut);
        self::assertSame($marge->raisonMasquage, $indicateurs->ecartMarge->libelle);
        // la marge vendue ne dépend d'aucun coût individuel : elle reste visible
        self::assertSame('30.00', $indicateurs->margeVendue->valeur);
    }

    public function testLeMasquageTientAussiQuandLaMargeATerminaisonNEstPasCalculable(): void
    {
        $this->projetAvecMarges(2, resteAFaire: null);

        $marge = $this->handler(Role::ChefDeProjet)(self::PROJET)->margeATerminaison;

        self::assertSame(StatutIndicateur::Masque, $marge->statut());
        self::assertSame([null, null, null, null], array_values($marge->termes));
    }

    public function testLeDirecteurVoitLesValeursSurDeuxPersonnes(): void
    {
        $this->projetAvecMarges(2);

        $marge = $this->handler(Role::Directeur)(self::PROJET)->margeATerminaison;

        self::assertSame('42.00', $marge->valeur);
        self::assertNull($marge->raisonMasquage);
    }
}
