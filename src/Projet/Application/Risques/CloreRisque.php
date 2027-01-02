<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Application\Risques;

final readonly class CloreRisque
{
    public function __construct(public string $projetId, public string $risqueId) {}
}
