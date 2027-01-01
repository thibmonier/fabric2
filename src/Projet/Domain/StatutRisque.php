<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Domain;

enum StatutRisque: string
{
    case Ouvert = 'ouvert';
    case Clos = 'clos';
}
