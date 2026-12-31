<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Application\Besoin;

use App\Statistiques\Domain\Quantite;

/** Besoins déclarés d'un projet et leur couverture. Mêmes données pour l'écran et l'API. */
final readonly class BesoinsDuProjet
{
    /** @param list<BesoinVue> $besoins */
    public function __construct(public array $besoins, public Quantite $nonCouvertTotal) {}
}
