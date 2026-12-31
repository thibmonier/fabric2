<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Domain;

/** Statut d'une personne sur une semaine, calculé à l'affichage et jamais enregistré (ADR-012). */
enum StatutOccupation: string
{
    case Libre = 'libre';
    case SousCharge = 'sous_charge';
    case Normal = 'normal';
    case Surcharge = 'surcharge';
    case Conges = 'conges';

    /** Une personne « à traiter » est libre, sous-chargée ou au-dessus de 100 % ; les congés et le normal n'appellent aucune action. */
    public function aTraiter(): bool
    {
        return \in_array($this, [self::Libre, self::SousCharge, self::Surcharge], true);
    }
}
