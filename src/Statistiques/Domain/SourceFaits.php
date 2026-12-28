<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Domain;

interface SourceFaits
{
    /** Temps jusqu'au jour inclus et dernier reste à faire saisi avant la fin du jour ; nul si le projet n'existe pas. */
    public function sommes(string $projetId, \DateTimeImmutable $jour): ?SommesFaits;
}
