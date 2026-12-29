<?php

declare(strict_types=1);

// Story: US-022

namespace App\Statistiques\Application;

use App\Statistiques\Domain\Quantite;

/** Tendance d'un projet, du plus ancien au plus récent point, et son budget (révisé, sinon vendu ; nul sans vendu). */
final readonly class HistoriqueAtterrissage
{
    /** @param list<PointAtterrissage> $points */
    public function __construct(public array $points, public ?Quantite $budget) {}
}
