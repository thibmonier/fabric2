<?php

declare(strict_types=1);

// Story: US-009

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
}
