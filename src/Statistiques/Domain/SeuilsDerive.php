<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Domain;

/** Seuils de la dérive de budget, en % du budget : orange (à surveiller) et rouge (critique), lus dans `seuil` (ADR-012). */
final readonly class SeuilsDerive
{
    public function __construct(public Quantite $orange, public Quantite $rouge) {}
}
