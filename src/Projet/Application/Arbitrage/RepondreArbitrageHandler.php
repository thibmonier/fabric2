<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Application\Arbitrage;

use App\Projet\Domain\Arbitrage;
use App\Projet\Domain\ArbitrageDejaTranche;
use App\Projet\Domain\ArbitrageInconnu;
use App\Projet\Domain\ArbitrageRepository;
use App\Projet\Domain\ChampsInvalides;
use App\Shared\Domain\Horloge;

/** Le droit PROJET_REPONDRE_ARBITRAGE (directeur seul) est exigé par l'appelant, sur le projet de la demande. */
final readonly class RepondreArbitrageHandler
{
    public function __construct(private ArbitrageRepository $arbitrages, private Horloge $horloge) {}

    /** @throws ArbitrageInconnu|ArbitrageDejaTranche|ChampsInvalides */
    public function __invoke(RepondreArbitrage $commande): Arbitrage
    {
        $arbitrage = $this->arbitrages->parId($commande->arbitrageId) ?? throw ArbitrageInconnu::pourId($commande->arbitrageId);
        $tranche = $arbitrage->trancher($commande->option, $commande->commentaire, $commande->auteur, $this->horloge->maintenant());
        $this->arbitrages->enregistrer($tranche);

        return $tranche;
    }
}
