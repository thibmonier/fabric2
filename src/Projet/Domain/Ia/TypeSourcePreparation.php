<?php

declare(strict_types=1);

// Story: US-070

namespace App\Projet\Domain\Ia;

enum TypeSourcePreparation: string
{
    case Note = 'note';
    case Risque = 'risque';
}
