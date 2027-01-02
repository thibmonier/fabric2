<?php

declare(strict_types=1);

// Story: US-070

namespace App\Projet\Domain\Ia;

/** Nature d'un élément à aborder au point CP / DP ; « point » est celui d'une simple note, sans décision ni action. */
enum TypeElementPreparation: string
{
    case Decision = 'decision';
    case Action = 'action';
    case Risque = 'risque';
    case Arbitrage = 'arbitrage';
    case Point = 'point';

    public function libelle(): string
    {
        return match ($this) {
            self::Decision => 'Décision à prendre',
            self::Action => 'Action échue',
            self::Risque => 'Risque ouvert',
            self::Arbitrage => 'Arbitrage en attente',
            self::Point => 'Point à aborder',
        };
    }
}
