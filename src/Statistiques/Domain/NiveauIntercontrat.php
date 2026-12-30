<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Domain;

/** Niveau d'une alerte de staffing, calculé à l'affichage et jamais enregistré. */
enum NiveauIntercontrat: string
{
    case Normal = 'normal';
    case Orange = 'orange';
    case Rouge = 'rouge';

    public function libelle(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Orange => 'À surveiller',
            self::Rouge => 'Critique',
        };
    }
}
