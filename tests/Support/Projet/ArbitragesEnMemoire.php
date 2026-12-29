<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\Arbitrage;
use App\Projet\Domain\ArbitrageDuPortefeuille;
use App\Projet\Domain\ArbitrageRepository;
use App\Projet\Domain\StatutArbitrage;

/** Le port des arbitrages, en mémoire : projets nommés par `avecProjet`, tri par échéance comme la vraie requête. */
final class ArbitragesEnMemoire implements ArbitrageRepository
{
    /** @var array<string, Arbitrage> */
    public array $arbitrages = [];
    /** @var array<string, array{string, string}> nom et client par projet */
    private array $projets = [];

    public function avecProjet(string $projetId, string $nom, string $client): self
    {
        $this->projets[$projetId] = [$nom, $client];

        return $this;
    }

    public function identifiantSuivant(): string
    {
        return \sprintf('0194f1c2-0005-7000-8000-%012d', \count($this->arbitrages) + 1);
    }

    public function ajouter(Arbitrage $arbitrage): void
    {
        $this->arbitrages[$arbitrage->id] = $arbitrage;
    }

    public function enregistrer(Arbitrage $arbitrage): void
    {
        $this->arbitrages[$arbitrage->id] = $arbitrage;
    }

    public function parId(string $id): ?Arbitrage
    {
        return $this->arbitrages[$id] ?? null;
    }

    public function duProjet(string $projetId): array
    {
        return array_values(array_filter($this->arbitrages, static fn(Arbitrage $a): bool => $a->projetId === $projetId && StatutArbitrage::Retiree !== $a->statut));
    }

    public function ouverts(): array
    {
        $ouverts = array_filter($this->arbitrages, static fn(Arbitrage $a): bool => StatutArbitrage::Ouverte === $a->statut);
        usort($ouverts, static fn(Arbitrage $a, Arbitrage $b): int => $a->echeance <=> $b->echeance);

        return array_map(fn(Arbitrage $a): ArbitrageDuPortefeuille => new ArbitrageDuPortefeuille($a, $this->projets[$a->projetId][0] ?? 'Projet', $this->projets[$a->projetId][1] ?? 'Client'), $ouverts);
    }
}
