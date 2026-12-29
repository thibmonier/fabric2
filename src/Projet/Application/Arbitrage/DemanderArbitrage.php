<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Application\Arbitrage;

final readonly class DemanderArbitrage
{
    /** @param list<string> $options */
    public function __construct(public string $projetId, public string $cause, public array $options, public string $echeance, public string $auteur) {}
}
