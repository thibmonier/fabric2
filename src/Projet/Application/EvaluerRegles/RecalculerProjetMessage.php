<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Application\EvaluerRegles;

/** Message asynchrone : recalculer les alertes et la santé d'un projet. Idempotent, donc rejouable sans risque. */
final readonly class RecalculerProjetMessage
{
    public function __construct(public string $projetId) {}
}
