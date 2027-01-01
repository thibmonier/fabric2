<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Domain;

/** Dérive totale = (Σ atterrissages − Σ vendus) ÷ Σ vendus des projets calculables (ADR-012) ; même formule que celle d'un projet (`Derive`). */
final class DeriveTotale
{
    public static function pourcentage(AtterrissageTotal $total): ?string
    {
        return Derive::pourcentage($total->atterrissage, $total->vendu);
    }
}
