<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Domain;

/** Où en est le report d'une alerte : en cours (masquée), revenue à la date dite, ou levée par une aggravation. */
enum EtatReport: string
{
    case Actif = 'actif';
    case Echu = 'echu';
    case Aggrave = 'aggrave';
}
