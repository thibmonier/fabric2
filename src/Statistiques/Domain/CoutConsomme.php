<?php

declare(strict_types=1);

// Story: US-008

namespace App\Statistiques\Domain;

/** Coût du consommé d'un projet valorisé par profil, et nombre de personnes distinctes derrière : base du masquage. `euros` nul si un temps n'a pas de tarif. */
final readonly class CoutConsomme
{
    public function __construct(public ?Quantite $euros, public int $personnes) {}
}
