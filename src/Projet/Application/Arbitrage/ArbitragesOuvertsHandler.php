<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Application\Arbitrage;

use App\Projet\Domain\ArbitrageDuPortefeuille;
use App\Projet\Domain\ArbitrageRepository;
use App\Shared\Domain\Horloge;

/** Les demandes à trancher, pour l'accueil du directeur (seule notification du prototype : pas d'e-mail). */
final readonly class ArbitragesOuvertsHandler
{
    public function __construct(private ArbitrageRepository $arbitrages, private Horloge $horloge) {}

    public function __invoke(): ArbitragesOuverts
    {
        $maintenant = $this->horloge->maintenant();
        $vues = array_map(static fn(ArbitrageDuPortefeuille $p): ArbitrageOuvertVue => new ArbitrageOuvertVue($p->arbitrage, $p->projetNom, $p->client, $p->arbitrage->enRetard($maintenant)), $this->arbitrages->ouverts());

        return new ArbitragesOuverts($vues, \count(array_filter($vues, static fn(ArbitrageOuvertVue $v): bool => $v->enRetard)), [] === $vues ? null : $vues[0]->arbitrage->echeance);
    }
}
