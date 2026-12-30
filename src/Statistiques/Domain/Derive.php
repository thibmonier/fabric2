<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Domain;

use App\Shared\Domain\DeriveBudget;

/** Dérive = atterrissage − budget révisé (CDC §10) ; positive : le projet dépasse son budget. */
final class Derive
{
    public const string FORMULE = DeriveBudget::FORMULE;

    public static function jours(?Quantite $atterrissage, ?Quantite $budgetRevise): ?Quantite
    {
        return null === $atterrissage || null === $budgetRevise ? null : Quantite::depuisCentiemes(DeriveBudget::ecart($atterrissage->centiemes(), $budgetRevise->centiemes()));
    }

    /** Part du budget révisé ; non calculée sans budget (ou à budget nul) : pas de division par zéro. */
    public static function pourcentage(?Quantite $atterrissage, ?Quantite $budgetRevise): ?string
    {
        $jours = self::jours($atterrissage, $budgetRevise);

        return null === $jours || null === $budgetRevise || $budgetRevise->estNul() ? null : $jours->enPourcentDe($budgetRevise);
    }
}
