<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Domain;

enum GraviteRisque: string
{
    case Faible = 'faible';
    case Moyenne = 'moyenne';
    case Elevee = 'elevee';

    public function libelle(): string
    {
        return match ($this) {
            self::Faible => 'Faible',
            self::Moyenne => 'Moyenne',
            self::Elevee => 'Élevée',
        };
    }
}
