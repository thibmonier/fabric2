<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Domain;

/** Un projet avec montant : consommé et reste à faire à la fin de la période (nul tant qu'aucun reste à faire n'est saisi). */
final readonly class ProjetCarnet
{
    public function __construct(public Quantite $montant, public Quantite $consomme, public ?Quantite $resteAFaire) {}
}
