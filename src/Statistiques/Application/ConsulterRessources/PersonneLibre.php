<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Application\ConsulterRessources;

/** Une personne libre de la semaine `premiereSemaine` à `derniereSemaine` (numéros de semaine ISO). */
final readonly class PersonneLibre
{
    public function __construct(public string $nom, public int $premiereSemaine, public int $derniereSemaine) {}
}
