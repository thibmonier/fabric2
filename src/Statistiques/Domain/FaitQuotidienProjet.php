<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Domain;

/**
 * Fait d'un projet à un jour (ADR-003) : consommé cumulé et reste à faire en jours, précalculés par RecalculerFaits.
 * `resteAFaire` est nul tant qu'un lot n'a aucun reste à faire saisi. `projetId` désigne le module Projet par identifiant.
 */
final readonly class FaitQuotidienProjet
{
    public function __construct(
        private string $projetId,
        private \DateTimeImmutable $jour,
        private Quantite $consomme,
        private ?Quantite $resteAFaire,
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
        return $this->consomme;
    }

    public function resteAFaire(): ?Quantite
    {
        return $this->resteAFaire;
    }

    public function statut(): StatutCalcul
    {
        return null === $this->resteAFaire ? StatutCalcul::ResteAFaireIncomplet : StatutCalcul::Complet;
    }
}
