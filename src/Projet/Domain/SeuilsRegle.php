<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Domain;

/** Seuils d'une règle en centièmes (de jour ou de pourcentage) ; null : la règle n'a pas ce niveau. */
final readonly class SeuilsRegle
{
    public function __construct(public ?int $orange, public ?int $rouge) {}

    public function niveau(int $centiemes): ?NiveauAlerte
    {
        return match (true) {
            null !== $this->rouge && $centiemes >= $this->rouge => NiveauAlerte::Rouge,
            null !== $this->orange && $centiemes >= $this->orange => NiveauAlerte::Orange,
            default => null,
        };
    }

    /** Seuil franchi pour ce niveau. */
    public function pour(NiveauAlerte $niveau): int
    {
        return (NiveauAlerte::Rouge === $niveau ? $this->rouge : $this->orange) ?? 0;
    }
}
