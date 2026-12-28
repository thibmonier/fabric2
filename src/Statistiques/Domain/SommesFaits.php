<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Domain;

/** Ce que les données sources donnent d'un projet à un jour : consommé cumulé, reste à faire (nul tant qu'un lot n'en a aucun). */
final readonly class SommesFaits
{
    public function __construct(public Quantite $consomme, public ?Quantite $resteAFaire) {}
}
