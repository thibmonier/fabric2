<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Domain;

/**
 * Fait d'un projet à un jour (ADR-003) : consommé cumulé et reste à faire en jours, précalculés par RecalculerFaits.
 * `resteAFaireJours` est nul tant qu'un lot n'a aucun reste à faire saisi. `projetId` désigne le module Projet par identifiant.
 */
class FaitQuotidienProjet
{
    public function __construct(
        private readonly string $projetId,
        private readonly \DateTimeImmutable $jour,
        private string $consommeJours,
        private ?string $resteAFaireJours,
        private StatutCalcul $statut,
    ) {}

    public function projetId(): string
    {
        return $this->projetId;
    }

    public function jour(): \DateTimeImmutable
    {
        return $this->jour;
    }

    public function consomme(): Quantite
    {
        return Quantite::depuis($this->consommeJours);
    }

    public function resteAFaire(): ?Quantite
    {
        return null === $this->resteAFaireJours ? null : Quantite::depuis($this->resteAFaireJours);
    }

    public function statut(): StatutCalcul
    {
        return $this->statut;
    }

    public function recalculer(Quantite $consomme, ?Quantite $resteAFaire, StatutCalcul $statut): void
    {
        $this->consommeJours = $consomme->enTexte();
        $this->resteAFaireJours = $resteAFaire?->enTexte();
        $this->statut = $statut;
    }
}
