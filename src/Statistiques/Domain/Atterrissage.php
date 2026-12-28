<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Domain;

/** Atterrissage = consommé + reste à faire (CDC §10). Formule unique : écrans, API et alertes l'appellent. */
final class Atterrissage
{
    public const string FORMULE = 'consomme + reste_a_faire';

    /** Sans reste à faire saisi, l'atterrissage n'est pas calculé (jamais une valeur trompeuse). */
    public static function calculer(Quantite $consomme, ?Quantite $resteAFaire): ?Quantite
    {
        return $resteAFaire?->plus($consomme);
    }
}
