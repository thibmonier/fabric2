<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Domain;

/** Une demande ouverte avec le projet et le client dont elle émane, pour l'accueil du directeur. */
final readonly class ArbitrageDuPortefeuille
{
    public function __construct(public Arbitrage $arbitrage, public string $projetNom, public string $client) {}
}
