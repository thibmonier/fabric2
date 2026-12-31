<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Application\ConsulterFinance;

use App\Statistiques\Domain\FiltresFinance;

/** Requête de l'écran et de l'API Finance : les filtres, et le tri du tableau (sans effet sur l'API). */
final readonly class ConsulterFinance
{
    public function __construct(public FiltresFinance $filtres, public ColonneFinance $tri = ColonneFinance::MargePerdue, public bool $descendant = true) {}
}
