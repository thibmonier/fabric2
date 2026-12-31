<?php

declare(strict_types=1);

// Story: US-043

namespace App\Shared\Domain;

enum EtatSonde: string
{
    case Joignable = 'joignable';
    case Refuse = 'refusé';
    case Injoignable = 'injoignable';
    case NonConfigure = 'non configuré';
}
