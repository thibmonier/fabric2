<?php

declare(strict_types=1);

// Story: US-008

namespace App\Statistiques\Domain;

/**
 * Coût du reste à faire = coût consommé ÷ jours consommés × reste à faire : le reste à faire est valorisé au coût journalier moyen du consommé.
 * shortcut: reste à faire saisi au niveau du lot, pas par profil ; valoriser par profil quand la saisie par profil existera.
 */
final class CoutResteAFaire
{
    public const string FORMULE = 'consomme / jours_consommes * reste_a_faire';

    public static function valoriser(?Quantite $resteAFaire, ?Quantite $coutConsomme, Quantite $joursConsommes): ?Quantite
    {
        if (null === $resteAFaire || null === $coutConsomme || $joursConsommes->estNul()) {
            return null;
        }

        return $coutConsomme->proportion($resteAFaire, $joursConsommes);
    }
}
