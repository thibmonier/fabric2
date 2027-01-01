<?php

declare(strict_types=1);

// Story: US-043, US-052

namespace App\Shared\Domain;

enum EtatSonde: string
{
    case Joignable = 'joignable';
    case Refuse = 'refusé';
    case RefuseFacturation = 'refusé : facturation';
    case Injoignable = 'injoignable';
    case NonConfigure = 'non configuré';
}
