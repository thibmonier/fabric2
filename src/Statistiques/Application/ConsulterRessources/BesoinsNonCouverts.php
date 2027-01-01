<?php

declare(strict_types=1);

// Story: US-046, US-047

namespace App\Statistiques\Application\ConsulterRessources;

use App\Statistiques\Domain\Quantite;

/** La tuile « Besoins non couverts » : `declare` est faux quand aucun besoin n'existe (« Aucun besoin déclaré », jamais « 0 j »). */
final readonly class BesoinsNonCouverts
{
    public function __construct(public bool $declare, public Quantite $jours, public int $projets) {}
}
