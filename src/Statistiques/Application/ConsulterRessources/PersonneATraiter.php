<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Application\ConsulterRessources;

use App\Statistiques\Domain\StatutOccupation;

/** Une personne libre, sous-chargée ou au-dessus de 100 % sur au moins une des semaines affichées, avec son taux semaine par semaine. */
final readonly class PersonneATraiter
{
    /** @param list<CelluleOccupation> $cellules */
    public function __construct(public string $id, public string $nom, public ?string $profil, public array $cellules) {}

    public function semainesLibres(): int
    {
        return \count(array_filter($this->cellules, static fn(CelluleOccupation $c): bool => StatutOccupation::Libre === $c->statut));
    }

    /** Libres et sous-chargées d'abord (on peut les staffer), puis celles qui ne sont qu'au-dessus de 100 %. */
    public function peutEtreStaffee(): bool
    {
        return array_any($this->cellules, static fn(CelluleOccupation $c): bool => \in_array($c->statut, [StatutOccupation::Libre, StatutOccupation::SousCharge], true));
    }
}
