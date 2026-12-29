<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\Arbitrage\ArbitragesDuProjetHandler;
use App\Projet\Application\Arbitrage\ArbitragesOuvertsHandler;
use App\Projet\Application\Arbitrage\DemanderArbitrage;
use App\Projet\Application\Arbitrage\DemanderArbitrageHandler;
use App\Projet\Application\Arbitrage\RepondreArbitrage;
use App\Projet\Application\Arbitrage\RepondreArbitrageHandler;
use App\Projet\Application\Arbitrage\RetirerArbitrage;
use App\Projet\Application\Arbitrage\RetirerArbitrageHandler;
use App\Projet\Domain\Arbitrage;
use App\Projet\Domain\ArbitrageDejaTranche;
use App\Projet\Domain\ArbitrageInconnu;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\StatutArbitrage;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\ArbitragesEnMemoire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-015 : demande complète (CA-1), réponse du DP (CA-2), demande en retard (CA-3), demande incomplète (CA-4) et retrait par le CP.
final class ArbitrageHandlersTest extends TestCase
{
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';

    private ArbitragesEnMemoire $base;
    private HorlogeFixe $horloge;

    protected function setUp(): void
    {
        $this->base = (new ArbitragesEnMemoire())->avecProjet(self::PROJET, 'Portail adhérents', 'Mutuelle Armor');
        $this->horloge = new HorlogeFixe(new \DateTimeImmutable('2026-12-28T10:00:00+01:00'));
    }

    public function testUneDemandeCompleteEstEnregistreeOuverte(): void
    {
        $arbitrage = $this->demander();

        self::assertSame(StatutArbitrage::Ouverte, $arbitrage->statut);
        self::assertSame(['Réduire le périmètre', 'Ajouter 40 jours'], $arbitrage->options);
        self::assertSame('2027-02-05', $arbitrage->echeance->format('Y-m-d'));
        self::assertSame('camille-cp', $arbitrage->demandePar);
        self::assertEquals($this->horloge->instant, $arbitrage->demandeLe);
        self::assertNull($arbitrage->optionRetenue);
        self::assertSame([$arbitrage->id => $arbitrage], $this->base->arbitrages);
    }

    /** @return iterable<string, array{string, list<string>, string, list<string>}> */
    public static function demandesIncompletes(): iterable
    {
        yield 'sans cause' => ['  ', ['A', 'B'], '05/02/2027', ['cause']];
        yield 'sans option' => ['Quoi ?', [], '05/02/2027', ['options']];
        yield 'une seule option' => ['Quoi ?', ['A', ' '], '05/02/2027', ['options']];
        yield 'sans échéance' => ['Quoi ?', ['A', 'B'], '', ['echeance']];
        yield 'échéance illisible' => ['Quoi ?', ['A', 'B'], 'bientôt', ['echeance']];
        yield 'tout manque' => ['', [], '', ['cause', 'options', 'echeance']];
    }

    /**
     * @param list<string> $options
     * @param list<string> $champs
     */
    #[DataProvider('demandesIncompletes')]
    public function testUneDemandeIncompleteDonneUnMessageParChampManquantSansRienEnregistrer(string $cause, array $options, string $echeance, array $champs): void
    {
        try {
            $this->demander($cause, $options, $echeance);
            self::fail('La demande incomplète doit être refusée.');
        } catch (ChampsInvalides $erreur) {
            self::assertEqualsCanonicalizing($champs, array_keys($erreur->erreurs));
        }
        self::assertSame([], $this->base->arbitrages);
    }

    public function testLeMessageDeLEcheanceManquanteEstCelDeLaMaquette(): void
    {
        try {
            $this->demander('Quoi ?', ['A', 'B'], '');
            self::fail('Refus attendu.');
        } catch (ChampsInvalides $erreur) {
            self::assertSame('Il manque l\'échéance : la demande ne peut pas être envoyée.', $erreur->erreurs['echeance']);
        }
    }

    public function testLeDirecteurTrancheAvecUneOptionUneReponseSonNomEtLaDate(): void
    {
        $arbitrage = $this->demander();

        $tranche = $this->repondre($arbitrage->id, 1, 'Pas de nouveau lot avant la recette.');

        self::assertSame(StatutArbitrage::Tranchee, $tranche->statut);
        self::assertSame(1, $tranche->optionRetenue);
        self::assertSame('Pas de nouveau lot avant la recette.', $tranche->reponse);
        self::assertSame('dominique-dp', $tranche->reponduPar);
        self::assertEquals($this->horloge->instant, $tranche->reponduLe);
        self::assertSame($tranche, $this->base->parId($arbitrage->id));
    }

    public function testLeCommentaireDeLaReponseEstFacultatif(): void
    {
        self::assertNull($this->repondre($this->demander()->id, 2, '  ')->reponse);
    }

    #[DataProvider('optionsInvalides')]
    public function testUneOptionHorsDemandeEstRefusee(int $option): void
    {
        $arbitrage = $this->demander();

        try {
            $this->repondre($arbitrage->id, $option);
            self::fail('Option refusée.');
        } catch (ChampsInvalides $erreur) {
            self::assertSame(['option'], array_keys($erreur->erreurs));
        }
        self::assertSame(StatutArbitrage::Ouverte, $this->base->arbitrages[$arbitrage->id]->statut);
    }

    /** @return iterable<string, array{int}> */
    public static function optionsInvalides(): iterable
    {
        yield 'zéro' => [0];
        yield 'au-delà' => [3];
        yield 'négative' => [-1];
    }

    public function testUneDemandeDejaTrancheeNePeutPlusEtreTranchee(): void
    {
        $arbitrage = $this->demander();
        $this->repondre($arbitrage->id, 1);

        $this->expectException(ArbitrageDejaTranche::class);

        $this->repondre($arbitrage->id, 2);
    }

    public function testRepondreAUneDemandeInconnueLeSignale(): void
    {
        $this->expectException(ArbitrageInconnu::class);

        $this->repondre('0194f1c2-0005-7000-8000-999999999999', 1);
    }

    public function testUneDemandeSansReponseDontLEcheanceEstPasseeResteOuverteEtEstEnRetard(): void
    {
        $retard = $this->demander(echeance: '24/12/2026');
        $jour = $this->demander(echeance: '28/12/2026');

        $ouverts = (new ArbitragesOuvertsHandler($this->base, $this->horloge))();

        self::assertSame(StatutArbitrage::Ouverte, $retard->statut);
        self::assertSame([$retard->id, $jour->id], array_map(static fn($a): string => $a->arbitrage->id, $ouverts->arbitrages));
        self::assertSame([true, false], array_map(static fn($a): bool => $a->enRetard, $ouverts->arbitrages));
        self::assertSame(1, $ouverts->enRetard);
        self::assertSame('2026-12-24', $ouverts->prochaineEcheance?->format('Y-m-d'));
    }

    public function testLesArbitragesOuvertsNeContiennentNiLesTranchesNiLesRetires(): void
    {
        $tranche = $this->demander();
        $retire = $this->demander();
        $ouverte = $this->demander();
        $this->repondre($tranche->id, 1);
        (new RetirerArbitrageHandler($this->base))(new RetirerArbitrage($retire->id));

        $ouverts = (new ArbitragesOuvertsHandler($this->base, $this->horloge))();

        self::assertSame([$ouverte->id], array_map(static fn($a): string => $a->arbitrage->id, $ouverts->arbitrages));
        self::assertSame('Portail adhérents', $ouverts->arbitrages[0]->projetNom);
        self::assertCount(2, (new ArbitragesDuProjetHandler($this->base, $this->horloge))(self::PROJET), 'La demande retirée disparaît de la fiche.');
    }

    public function testSansDemandeOuverteIlNYADeProchaineEcheanceNiDeRetard(): void
    {
        $ouverts = (new ArbitragesOuvertsHandler($this->base, $this->horloge))();

        self::assertSame([], $ouverts->arbitrages);
        self::assertSame(0, $ouverts->enRetard);
        self::assertNull($ouverts->prochaineEcheance);
    }

    public function testLeChefDeProjetRetireUneDemandeNonTranchee(): void
    {
        $arbitrage = $this->demander();

        (new RetirerArbitrageHandler($this->base))(new RetirerArbitrage($arbitrage->id));

        self::assertSame(StatutArbitrage::Retiree, $this->base->arbitrages[$arbitrage->id]->statut);
    }

    public function testUneDemandeTrancheeNePeutPlusEtreRetiree(): void
    {
        $arbitrage = $this->demander();
        $this->repondre($arbitrage->id, 1);

        $this->expectException(ArbitrageDejaTranche::class);

        (new RetirerArbitrageHandler($this->base))(new RetirerArbitrage($arbitrage->id));
    }

    public function testLaFicheIndiqueLeRetardDesDemandesDuProjet(): void
    {
        $this->demander(echeance: '24/12/2026');

        $vues = (new ArbitragesDuProjetHandler($this->base, $this->horloge))(self::PROJET);

        self::assertTrue($vues[0]->enRetard);
    }

    /** @param list<string> $options */
    private function demander(string $cause = 'Faut-il réduire le périmètre de la recette ?', array $options = ['Réduire le périmètre', 'Ajouter 40 jours'], string $echeance = '05/02/2027'): Arbitrage
    {
        return (new DemanderArbitrageHandler($this->base, $this->horloge))(new DemanderArbitrage(self::PROJET, $cause, $options, $echeance, 'camille-cp'));
    }

    private function repondre(string $id, int $option, ?string $commentaire = null): Arbitrage
    {
        return (new RepondreArbitrageHandler($this->base, $this->horloge))(new RepondreArbitrage($id, $option, $commentaire, 'dominique-dp'));
    }
}
