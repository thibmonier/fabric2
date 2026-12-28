<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

enum TypeAnomalie: string
{
    case Format = 'format';
    case Valeur = 'valeur';
    /** Une référence (collaborateur, client, projet, lot) sans objet ni correspondance : US-004. */
    case IdentifiantInconnu = 'identifiant_inconnu';

    public function libelle(): string
    {
        return match ($this) {
            self::Format => 'Format',
            self::Valeur => 'Valeur',
            self::IdentifiantInconnu => 'Identifiant inconnu',
        };
    }
}
