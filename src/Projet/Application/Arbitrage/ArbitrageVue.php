<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Application\Arbitrage;

use App\Projet\Domain\Arbitrage;

final readonly class ArbitrageVue
{
    public function __construct(public Arbitrage $arbitrage, public bool $enRetard) {}
}
