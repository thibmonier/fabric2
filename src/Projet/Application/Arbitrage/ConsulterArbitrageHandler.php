<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Application\Arbitrage;

use App\Projet\Domain\Arbitrage;
use App\Projet\Domain\ArbitrageInconnu;
use App\Projet\Domain\ArbitrageRepository;

/** Retrouve une demande : l'appelant en déduit le projet pour vérifier ses droits avant d'agir. */
final readonly class ConsulterArbitrageHandler
{
    public function __construct(private ArbitrageRepository $arbitrages) {}

    /** @throws ArbitrageInconnu */
    public function __invoke(string $id): Arbitrage
    {
        return $this->arbitrages->parId($id) ?? throw ArbitrageInconnu::pourId($id);
    }
}
