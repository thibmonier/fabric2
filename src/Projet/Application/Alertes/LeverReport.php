<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Application\Alertes;

/** Commande : lever à la demande le report d'une alerte ouverte. */
final readonly class LeverReport
{
    public function __construct(public string $alerteId) {}
}
