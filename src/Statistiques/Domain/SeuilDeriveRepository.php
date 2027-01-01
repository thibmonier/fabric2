<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Domain;

interface SeuilDeriveRepository
{
    /** Dérive (en % du budget) à partir de laquelle un projet est critique : le seuil rouge de `derive_budget`, historisé dans `seuil`. */
    public function rouge(): Quantite;
}
