<?php

declare(strict_types=1);

// Story: US-003

namespace App\Projet\Domain;

/** Colonnes triables de la liste des projets ; le nom est le tri par défaut tant que la dérive n'existe pas (sprint 2). */
enum ColonneTri: string
{
    case Nom = 'nom';
    case Client = 'client';
    case Consomme = 'consomme';

    /** Valeur inconnue ou absente : tri par défaut, jamais d'erreur (le paramètre vient de l'URL). */
    public static function depuis(?string $valeur): self
    {
        return null === $valeur ? self::Nom : (self::tryFrom($valeur) ?? self::Nom);
    }
}
