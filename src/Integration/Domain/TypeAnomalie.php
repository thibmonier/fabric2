<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

// « identifiant_inconnu » arrive avec les correspondances (US-004).
enum TypeAnomalie: string
{
    case Format = 'format';
    case Valeur = 'valeur';

    public function libelle(): string
    {
        return match ($this) {
            self::Format => 'Format',
            self::Valeur => 'Valeur',
        };
    }
}
