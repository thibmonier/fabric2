<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Application\Arbitrage;

use App\Projet\Domain\Arbitrage;
use App\Projet\Domain\ArbitrageDejaTranche;
use App\Projet\Domain\ArbitrageInconnu;
use App\Projet\Domain\ArbitrageRepository;

/** Le chef de projet retire une demande non tranchée (réponse par défaut du sprint 4). Droit PROJET_DEMANDER_ARBITRAGE exigé par l'appelant. */
final readonly class RetirerArbitrageHandler
{
    public function __construct(private ArbitrageRepository $arbitrages) {}

    /** @throws ArbitrageInconnu|ArbitrageDejaTranche */
    public function __invoke(RetirerArbitrage $commande): Arbitrage
    {
        $arbitrage = $this->arbitrages->parId($commande->arbitrageId) ?? throw ArbitrageInconnu::pourId($commande->arbitrageId);
        $retiree = $arbitrage->retirer();
        $this->arbitrages->enregistrer($retiree);

        return $retiree;
    }
}
