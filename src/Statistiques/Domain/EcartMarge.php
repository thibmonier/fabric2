<?php

declare(strict_types=1);

// Story: US-008

namespace App\Statistiques\Domain;

/** Écart = marge vendue − marge à terminaison, en points. Rouge au-delà du seuil paramétré (strictement) ; une marge qui dépasse la vendue n'alerte jamais. */
final readonly class EcartMarge
{
    private function __construct(public Quantite $points, public StatutEcart $statut) {}

    public static function entre(?Quantite $vendue, ?Quantite $terminaison, Quantite $seuil): ?self
    {
        if (null === $vendue || null === $terminaison) {
            return null;
        }
        $points = $vendue->moins($terminaison);

        return new self($points, $points->plusGrandQue($seuil) ? StatutEcart::Rouge : StatutEcart::Normal);
    }
}
