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
    /** Export « people » de Float (US-067) : le total planifié par Float n'est pas la somme des lignes lues, pour une personne et une semaine. */
    case TotalIncoherent = 'total_incoherent';

    public function libelle(): string
    {
        return match ($this) {
            self::Format => 'Format',
            self::Valeur => 'Valeur',
            self::IdentifiantInconnu => 'Identifiant inconnu',
            self::TotalIncoherent => 'Total planifié incohérent',
        };
    }
}
