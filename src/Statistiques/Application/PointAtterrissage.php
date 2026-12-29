<?php

declare(strict_types=1);

// Story: US-022

namespace App\Statistiques\Application;

use App\Statistiques\Domain\Quantite;

/** Un point de la tendance : consommé cumulé à ce jour et atterrissage, nul tant qu'aucun reste à faire n'était saisi. */
final readonly class PointAtterrissage
{
    public function __construct(public \DateTimeImmutable $jour, public Quantite $consomme, public ?Quantite $atterrissage) {}
}
