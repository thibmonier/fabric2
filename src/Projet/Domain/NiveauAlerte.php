<?php

declare(strict_types=1);

// Story: US-009, US-054

namespace App\Projet\Domain;

enum NiveauAlerte: string
{
    case Orange = 'orange';
    case Rouge = 'rouge';

    public function libelle(): string
    {
        return match ($this) {
            self::Orange => 'À surveiller',
            self::Rouge => 'Critique',
        };
    }

    /** Vrai si ce niveau est strictement plus grave que l'autre (orange < rouge). */
    public function depasse(self $autre): bool
    {
        return self::Rouge === $this && self::Orange === $autre;
    }
}
