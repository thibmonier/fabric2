<?php

declare(strict_types=1);

// Story: US-012

namespace App\Projet\Domain;

/** Tendance d'un axe depuis la semaine précédente, saisie par le chef de projet (jamais calculée). */
enum Tendance: string
{
    case Hausse = 'hausse';
    case Stable = 'stable';
    case Baisse = 'baisse';
}
