<?php

declare(strict_types=1);

// Story: US-055

namespace App\Projet\Domain;

/** Nature d'une échéance de l'accueil ; l'ordre des cas départage deux échéances de même jour. */
enum TypeEcheance: string
{
    case Jalon = 'jalon';
    case Facturation = 'facturation';
    case Action = 'action';
    case PointHebdo = 'point_hebdo';

    public function libelle(): string
    {
        return match ($this) {
            self::Jalon => 'Jalon',
            self::Facturation => 'Facturation',
            self::Action => 'Action',
            self::PointHebdo => 'Point hebdomadaire',
        };
    }

    public function rang(): int
    {
        return array_search($this, self::cases(), true) ?: 0;
    }
}
