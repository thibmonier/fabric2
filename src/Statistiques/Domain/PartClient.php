<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

/** Un client classé du bloc « Poids des clients » : sa part du montant des contrats actifs, en pourcentage entier. */
final readonly class PartClient
{
    public function __construct(public string $nom, public Quantite $montant, public int $pourcent) {}
}
