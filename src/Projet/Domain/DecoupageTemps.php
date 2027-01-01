<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Domain;

/** Les découpages du détail des temps : une liste fermée, jamais une colonne choisie par l'appelant. */
enum DecoupageTemps: string
{
    case Personne = 'personne';
    case Profil = 'profil';
    case Lot = 'lot';

    public static function depuis(string $texte): ?self
    {
        return self::tryFrom($texte);
    }
}
