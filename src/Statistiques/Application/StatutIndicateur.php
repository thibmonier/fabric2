<?php

declare(strict_types=1);

// Story: US-008

namespace App\Statistiques\Application;

enum StatutIndicateur: string
{
    case Calcule = 'calcule';
    case NonCalculable = 'non_calculable';
    case Masque = 'masque';
}
