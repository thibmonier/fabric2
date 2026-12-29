<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Application\Arbitrage;

final readonly class RetirerArbitrage
{
    public function __construct(public string $arbitrageId) {}
}
