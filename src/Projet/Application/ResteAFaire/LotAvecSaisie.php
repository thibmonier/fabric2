<?php

declare(strict_types=1);

// Story: US-033

namespace App\Projet\Application\ResteAFaire;

use App\Projet\Domain\LotResume;
use App\Projet\Domain\ResteAFaire;

/** Une ligne du tableau de saisie : le lot et sa dernière saisie (nulle tant que personne n'a saisi). */
final readonly class LotAvecSaisie
{
    public function __construct(public LotResume $lot, public ?ResteAFaire $derniere) {}
}
