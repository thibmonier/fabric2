<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Application\Arbitrage;

use App\Projet\Domain\Arbitrage;
use App\Projet\Domain\ArbitrageRepository;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\DateSaisie;
use App\Shared\Domain\Horloge;

/** Cas d'usage unique de l'écran et de l'API. Le droit PROJET_DEMANDER_ARBITRAGE est exigé par l'appelant. */
final readonly class DemanderArbitrageHandler
{
    public function __construct(private ArbitrageRepository $arbitrages, private Horloge $horloge) {}

    /** @throws ChampsInvalides un message par champ manquant ou illisible */
    public function __invoke(DemanderArbitrage $commande): Arbitrage
    {
        $echeance = '' === trim($commande->echeance) ? null : DateSaisie::depuis($commande->echeance);
        $illisible = null === $echeance && '' !== trim($commande->echeance);
        $arbitrage = null;
        $erreurs = [];
        try {
            $arbitrage = Arbitrage::demander($this->arbitrages->identifiantSuivant(), $commande->projetId, $commande->cause, $commande->options, $echeance, $commande->auteur, $this->horloge->maintenant());
        } catch (ChampsInvalides $erreur) {
            $erreurs = $erreur->erreurs;
        }
        $illisible && $erreurs['echeance'] = 'Date attendue au format jj/mm/aaaa.';
        if (null === $arbitrage || [] !== $erreurs) {
            throw new ChampsInvalides($erreurs);
        }
        $this->arbitrages->ajouter($arbitrage);

        return $arbitrage;
    }
}
