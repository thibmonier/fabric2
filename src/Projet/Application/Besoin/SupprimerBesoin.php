<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Application\Besoin;

final readonly class SupprimerBesoin
{
    public function __construct(public string $projetId, public string $besoinId) {}
}
