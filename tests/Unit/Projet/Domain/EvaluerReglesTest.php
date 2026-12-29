<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\EvaluerRegles;
use App\Projet\Domain\FaitsProjet;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\RegleConsommeSuperieurBudget;
use App\Projet\Domain\RegleDeriveBudget;
use App\Projet\Domain\RegleResteAFaireAncien;
use App\Projet\Domain\RegleSansPointHebdo;
use App\Projet\Domain\SeuilsAlertes;
use App\Projet\Domain\StatutCalcule;
use PHPUnit\Framework\TestCase;

// US-016 : toutes les règles sur les mêmes faits ; le statut est le niveau le plus grave.
final class EvaluerReglesTest extends TestCase
{
    private function moteur(): EvaluerRegles
    {
        return new EvaluerRegles([new RegleDeriveBudget(), new RegleConsommeSuperieurBudget(), new RegleSansPointHebdo(), new RegleResteAFaireAncien()]);
    }

    public function testUnProjetSansAlerteEstVert(): void
    {
        $resultats = $this->moteur()->evaluer(new FaitsProjet(10000, 32000, 31000, true, true, 2, 3), SeuilsAlertes::parDefaut());

        self::assertSame([], $resultats);
        self::assertSame(StatutCalcule::Vert, StatutCalcule::depuis(array_map(static fn($r) => $r->niveau, $resultats)));
    }

    public function testLeConsommeAuDessusDuBudgetPasseRougeEtCumuleAvecLaDerive(): void
    {
        $resultats = $this->moteur()->evaluer(new FaitsProjet(33000, 32000, 36000, true, true, 2, 3), SeuilsAlertes::parDefaut());

        self::assertSame(['derive_budget', 'consomme_superieur_budget'], array_map(static fn($r): string => $r->regle, $resultats));
        self::assertSame(StatutCalcule::Rouge, StatutCalcule::depuis(array_map(static fn($r) => $r->niveau, $resultats)));
    }

    public function testLeStatutEstLeNiveauLePlusGrave(): void
    {
        self::assertSame(StatutCalcule::Orange, StatutCalcule::depuis([NiveauAlerte::Orange, NiveauAlerte::Orange]));
        self::assertSame(StatutCalcule::Rouge, StatutCalcule::depuis([NiveauAlerte::Orange, NiveauAlerte::Rouge]));
        self::assertSame(StatutCalcule::Vert, StatutCalcule::depuis([]));
        self::assertSame(['Sous contrôle', 'À surveiller', 'Critique'], array_map(static fn(StatutCalcule $s): string => $s->libelle(), StatutCalcule::cases()));
    }

    public function testSansLigneEnBaseLesSeuilsDuCdcSAppliquent(): void
    {
        $seuils = new SeuilsAlertes([]);

        self::assertSame([500, 1000], [$seuils->pour('derive_budget')->orange, $seuils->pour('derive_budget')->rouge]);
        self::assertSame([300, null], [$seuils->pour('point_hebdo_manquant')->orange, $seuils->pour('point_hebdo_manquant')->rouge]);
        self::assertSame([1400, 2800], [$seuils->pour('reste_a_faire_ancien')->orange, $seuils->pour('reste_a_faire_ancien')->rouge]);
        self::assertSame([null, null], [$seuils->pour('consomme_superieur_budget')->orange, $seuils->pour('consomme_superieur_budget')->rouge]);
    }
}
