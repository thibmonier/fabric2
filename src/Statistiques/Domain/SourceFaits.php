<?php

declare(strict_types=1);

// Story: US-006, US-022

namespace App\Statistiques\Domain;

interface SourceFaits
{
    /** Temps jusqu'au jour inclus et dernier reste à faire saisi avant la fin du jour ; nul si le projet n'existe pas. */
    public function sommes(string $projetId, \DateTimeImmutable $jour): ?SommesFaits;

    /** Jour du plus ancien temps du projet : début de l'historique ; nul sans aucun temps ou si le projet n'existe pas. */
    public function premierJourDeTemps(string $projetId): ?\DateTimeImmutable;
}
