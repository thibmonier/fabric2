<?php

declare(strict_types=1);

// Story: US-010

namespace App\Projet\Domain;

/** Ferme : confirmée. Provisoire : à confirmer ; le libellé le dit, la couleur ne suffit jamais. */
enum NatureAffectation: string
{
    case Ferme = 'ferme';
    case Provisoire = 'provisoire';

    public function libelle(): string
    {
        return match ($this) {
            self::Ferme => 'Ferme',
            self::Provisoire => 'Provisoire',
        };
    }
}
