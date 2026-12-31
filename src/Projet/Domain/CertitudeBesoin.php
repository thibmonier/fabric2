<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Domain;

enum CertitudeBesoin: string
{
    case Ferme = 'ferme';
    case Probable = 'probable';

    public function libelle(): string
    {
        return match ($this) {
            self::Ferme => 'Ferme',
            self::Probable => 'Probable',
        };
    }
}
