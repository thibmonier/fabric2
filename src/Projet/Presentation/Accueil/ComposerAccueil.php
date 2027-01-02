<?php

declare(strict_types=1);

// Story: US-017, US-018, US-019, US-039, US-055

namespace App\Projet\Presentation\Accueil;

use App\Projet\Application\Accueil\ProchainesEcheancesHandler;
use App\Projet\Application\Accueil\SyntheseProjetsHandler;
use App\Projet\Application\ActionsSemaine\ActionsDeLaSemaineHandler;
use App\Projet\Application\Alertes\AlertesPrioritairesHandler;
use App\Projet\Application\Arbitrage\ArbitragesOuvertsHandler;
use App\Projet\Application\ControlerAlertes\DernierControleAlertesHandler;
use App\Projet\Application\DecisionsAPrendre\DecisionsAPrendreHandler;
use App\Projet\Application\FacturationEnRetard\FacturationEnRetardHandler;
use App\Projet\Application\MargePerdue\MargePerdueHandler;
use App\Projet\Application\SuiviSemaine\FactureSurContratHandler;
use App\Projet\Application\SuiviSemaine\TempsSaisisSemaineHandler;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Presentation\DroitProjets;
use App\Statistiques\Application\ActiviteQuatreSemaines\ConsulterActiviteHandler;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Le service unique de composition de l'accueil : l'écran (AccueilController) et GET /api/v1/accueil l'appellent, donc montrent la même chose.
 * Les droits sont contrôlés avant toute lecture : PROJETS_PILOTER pour l'accueil, puis DECISIONS_VOIR et ACTIVITE_VOIR pour les blocs du directeur
 * (le chef de projet n'a que les siens). L'administrateur lit les projets mais n'a pas cet accueil (PROJETS_PILOTER) : il est refusé avant d'ouvrir une seule requête.
 */
final readonly class ComposerAccueil
{
    public function __construct(
        private DroitProjets $droit,
        private AuthorizationCheckerInterface $autorisations,
        private SyntheseProjetsHandler $synthese,
        private AlertesPrioritairesHandler $alertes,
        private ActionsDeLaSemaineHandler $actions,
        private ArbitragesOuvertsHandler $arbitrages,
        private DecisionsAPrendreHandler $decisions,
        private FacturationEnRetardHandler $facturationEnRetard,
        private ConsulterActiviteHandler $activite,
        private FactureSurContratHandler $facture,
        private TempsSaisisSemaineHandler $tempsSaisis,
        private MargePerdueHandler $margePerdue,
        private ProchainesEcheancesHandler $echeances,
        private DernierControleAlertesHandler $dernierControle,
    ) {}

    /** @throws AccessDeniedException */
    public function __invoke(): AccueilCompose
    {
        $this->droit->exigerPiloter();
        $directeur = $this->droit->peutVoirDecisions();
        $synthese = ($this->synthese)();
        $alertes = ($this->alertes)();
        $projets = array_map(static fn($l): ProjetConsomme => $l->projet, $synthese->projets);
        $echeances = ($this->echeances)($projets, $directeur);
        $controle = ($this->dernierControle)();
        if (!$directeur) {

            return new AccueilCompose(
                $synthese,
                $alertes,
                false,
                ($this->actions)($projets),
                facture: ($this->facture)(array_column(array_map(static fn($l): array => [$l->projet->id, $l->indicateurs->venduEuros], $synthese->projets), 1, 0)),
                tempsSaisis: ($this->tempsSaisis)($projets),
                prochainesEcheances: $echeances,
                dernierControle: $controle,
                controleDetaille: $this->droit->peutVoirControleAlertes(),
            );
        }
        $arbitrages = ($this->arbitrages)();

        return new AccueilCompose(
            $synthese,
            $alertes,
            true,
            null,
            $arbitrages,
            ($this->decisions)($synthese, $arbitrages),
            ($this->facturationEnRetard)(),
            $this->autorisations->isGranted('ACTIVITE_VOIR') ? ($this->activite)() : null,
            margePerdue: ($this->margePerdue)($synthese->projets),
            prochainesEcheances: $echeances,
            dernierControle: $controle,
            controleDetaille: $this->droit->peutVoirControleAlertes(),
        );
    }
}
