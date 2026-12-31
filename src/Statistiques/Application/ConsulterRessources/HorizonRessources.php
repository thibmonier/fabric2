<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Application\ConsulterRessources;

/** Horizon de l'écran, en semaines à partir du lundi suivant (liste fermée de la maquette ; 6 mois = 26 semaines, 12 mois = 52). */
enum HorizonRessources: string
{
    case DouzeSemaines = '12s';
    case QuatreSemaines = '4s';
    case SixMois = '6m';
    case DouzeMois = '12m';

    public function semaines(): int
    {
        return match ($this) {
            self::DouzeSemaines => 12,
            self::QuatreSemaines => 4,
            self::SixMois => 26,
            self::DouzeMois => 52,
        };
    }

    public function libelle(): string
    {
        return match ($this) {
            self::DouzeSemaines => '12 semaines',
            self::QuatreSemaines => '4 semaines',
            self::SixMois => '6 mois',
            self::DouzeMois => '12 mois',
        };
    }
}
