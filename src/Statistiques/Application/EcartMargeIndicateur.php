<?php

declare(strict_types=1);

// Story: US-008

namespace App\Statistiques\Application;

/** Écart entre marge vendue et marge à terminaison : `statut` vaut rouge, normal, non_calculable ou masque, et `libelle` le dit toujours en toutes lettres. */
final readonly class EcartMargeIndicateur
{
    public function __construct(public ?string $points, public string $statut, public string $libelle) {}
}
