<?php

declare(strict_types=1);

// Story: US-017, US-018, US-019, US-039, US-055

namespace App\Projet\Presentation\Accueil;

use App\Projet\Application\Accueil\ProchainesEcheances;
use App\Projet\Application\Accueil\SyntheseProjets;
use App\Projet\Application\ActionsSemaine\ActionsDeLaSemaine;
use App\Projet\Application\Alertes\AlertesPrioritaires;
use App\Projet\Application\Arbitrage\ArbitragesOuverts;
use App\Projet\Application\DecisionsAPrendre\DecisionsAPrendre;
use App\Projet\Application\FacturationEnRetard\FacturationEnRetard;
use App\Projet\Application\MargePerdue\MargePerdue;
use App\Projet\Application\SuiviSemaine\FactureSurContrat;
use App\Projet\Application\SuiviSemaine\TempsSaisisSemaine;
use App\Projet\Domain\ControleAlertes;
use App\Statistiques\Application\ActiviteQuatreSemaines\ActiviteQuatreSemaines;

/**
 * Tout ce qu'un accueil de projets montre, composé une seule fois pour l'écran et pour l'API. Les blocs d'un profil sont nuls pour l'autre :
 * le chef de projet a ses actions de la semaine, son facturé sur contrat et ses temps saisis ; le directeur a les arbitrages, les décisions, la facturation en retard et l'activité.
 */
final readonly class AccueilCompose
{
    public function __construct(
        public SyntheseProjets $synthese,
        public AlertesPrioritaires $alertes,
        public bool $coutsVisibles,
        public ?ActionsDeLaSemaine $aFaire = null,
        public ?ArbitragesOuverts $arbitrages = null,
        public ?DecisionsAPrendre $decisions = null,
        public ?FacturationEnRetard $facturationEnRetard = null,
        public ?ActiviteQuatreSemaines $activite = null,
        public ?FactureSurContrat $facture = null,
        public ?TempsSaisisSemaine $tempsSaisis = null,
        public ?MargePerdue $margePerdue = null,
        public ?ProchainesEcheances $prochainesEcheances = null,
        public ?ControleAlertes $dernierControle = null,
        /** Projets évalués et échecs du dernier contrôle : pour qui a CONTROLE_ALERTES_VOIR seulement ; sinon l'horodatage seul. */
        public bool $controleDetaille = false,
    ) {}
}
