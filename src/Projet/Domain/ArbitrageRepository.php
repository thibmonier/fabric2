<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Domain;

interface ArbitrageRepository
{
    public function identifiantSuivant(): string;

    public function ajouter(Arbitrage $arbitrage): void;

    /** Remplace la demande par sa nouvelle valeur (tranchée ou retirée). */
    public function enregistrer(Arbitrage $arbitrage): void;

    public function parId(string $id): ?Arbitrage;

    /** @return list<Arbitrage> demandes du projet sauf les retirées ; les ouvertes d'abord (échéance la plus proche), puis les tranchées (la plus récente d'abord) */
    public function duProjet(string $projetId): array;

    /** @return list<ArbitrageDuPortefeuille> demandes ouvertes de tous les projets, échéance la plus proche d'abord */
    public function ouverts(): array;
}
