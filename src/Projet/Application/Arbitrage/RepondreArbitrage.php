<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Application\Arbitrage;

final readonly class RepondreArbitrage
{
    /** @param int $option rang (à partir de 1) de l'option retenue */
    public function __construct(public string $arbitrageId, public int $option, public ?string $commentaire, public string $auteur) {}
}
