<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Domain;

enum CategorieActivite: string
{
    case Ferme = 'ferme';
    case Provisoire = 'provisoire';
    case Conges = 'conges';
    case SansMission = 'sans_mission';
}
