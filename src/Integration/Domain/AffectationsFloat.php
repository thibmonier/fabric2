<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Domain;

/**
 * Port : lit les allocations de Float. Lecture seule par construction : aucune méthode d'écriture (ADR-010).
 */
interface AffectationsFloat
{
    /**
     * @return iterable<AllocationFloat> toutes les pages, lues au fil de l'eau
     *
     * @throws JetonFloatRefuse
     * @throws FloatIndisponible
     */
    public function allocations(): iterable;
}
