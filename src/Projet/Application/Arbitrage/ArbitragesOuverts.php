<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Application\Arbitrage;

final readonly class ArbitragesOuverts
{
    /** @param list<ArbitrageOuvertVue> $arbitrages l'échéance la plus proche d'abord */
    public function __construct(public array $arbitrages, public int $enRetard, public ?\DateTimeImmutable $prochaineEcheance) {}
}
