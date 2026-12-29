<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Domain;

enum StatutArbitrage: string
{
    case Ouverte = 'ouverte';
    case Tranchee = 'tranchee';
    case Retiree = 'retiree';
}
