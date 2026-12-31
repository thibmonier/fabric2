<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Application\ConsulterRessources;

use App\Statistiques\Domain\Quantite;

/** Un besoin à couvrir sur un projet (jours non couverts d'un profil sur les quatre premières semaines) et les personnes du profil libres pour le couvrir. */
final readonly class ActionBesoin
{
    /** @param list<PersonneLibre> $libres */
    public function __construct(public string $projet, public string $profil, public Quantite $jours, public array $libres) {}
}
