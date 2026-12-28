<?php

declare(strict_types=1);

// Story: US-008

namespace App\Statistiques\Domain;

/** Statut de l'écart de marge : toujours accompagné de son libellé, la couleur seule ne porte jamais l'information. */
enum StatutEcart: string
{
    case Rouge = 'rouge';
    case Normal = 'normal';

    public function libelle(): string
    {
        return match ($this) {
            self::Rouge => 'Rouge : la marge à terminaison est trop sous la marge vendue',
            self::Normal => 'Normal : écart de marge dans la limite',
        };
    }
}
