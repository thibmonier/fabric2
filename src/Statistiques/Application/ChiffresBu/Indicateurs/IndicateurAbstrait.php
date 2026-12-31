<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Application\ChiffresBu\Indicateurs;

use App\Statistiques\Application\ChiffresBu\Indicateur;
use App\Statistiques\Domain\CiblesBu;

/** Valeurs par défaut du plus grand nombre : sans cible, sans coût, sans précision, en unité entière. */
abstract class IndicateurAbstrait implements Indicateur
{
    public function revelerCout(): bool
    {
        return false;
    }

    public function cible(CiblesBu $cibles): array
    {
        return [null, null];
    }

    public function precision(): ?array
    {
        return null;
    }

    public function enKiloEuros(): bool
    {
        return false;
    }
}
