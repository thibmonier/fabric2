<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Domain;

enum Role: string
{
    case ChefDeProjet = 'CP';
    case Directeur = 'DP';
    case Administrateur = 'ADMIN';

    public function libelle(): string
    {
        return match ($this) {
            self::ChefDeProjet => 'Chef de projet',
            self::Directeur => 'Directeur de projets',
            self::Administrateur => 'Administrateur',
        };
    }
}
