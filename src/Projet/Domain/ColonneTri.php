<?php

declare(strict_types=1);

// Story: US-003

namespace App\Projet\Domain;

/** Colonnes triables de la liste des projets ; la dérive (décroissante) est le tri par défaut : les projets qui dérivent d'abord. */
enum ColonneTri: string
{
    case Derive = 'derive';
    case Nom = 'nom';
    case Client = 'client';
    case Consomme = 'consomme';

    /** Valeur inconnue ou absente : tri par défaut, jamais d'erreur (le paramètre vient de l'URL). */
    public static function depuis(?string $valeur): self
    {
        return null === $valeur ? self::Derive : (self::tryFrom($valeur) ?? self::Derive);
    }
}
