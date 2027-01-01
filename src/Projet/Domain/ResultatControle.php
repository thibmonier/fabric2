<?php

declare(strict_types=1);

// Story: US-056

namespace App\Projet\Domain;

/** `reussi` : aucun échec ; `partiel` : au moins un projet évalué et au moins un échec ; `echec` : tous les projets en échec. */
enum ResultatControle: string
{
    case Reussi = 'reussi';
    case Partiel = 'partiel';
    case Echec = 'echec';

    public static function depuis(int $evalues, int $echecs): self
    {
        return match (true) {
            0 === $echecs => self::Reussi,
            0 === $evalues => self::Echec,
            default => self::Partiel,
        };
    }
}
