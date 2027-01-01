<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Application\ConsulterRessources;

use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\StatutOccupation;

/** Le taux d'une personne sur une semaine (null en congés : jamais zéro) et son statut. */
final readonly class CelluleOccupation
{
    public function __construct(public \DateTimeImmutable $semaine, public StatutOccupation $statut, public ?Quantite $taux) {}
}
