<?php

declare(strict_types=1);

// Story: US-006, US-016

namespace App\Shared\Domain;

/**
 * Règle de dérive de budget (CDC §10), unique pour les statistiques et le moteur d'alertes.
 * Tout en centièmes entiers : jamais de flottant.
 */
final class DeriveBudget
{
    public const string FORMULE = 'atterrissage - budget_revise';

    /** Dérive = atterrissage − budget révisé ; positive : le projet dépasse son budget. */
    public static function ecart(int $atterrissage, int $budgetRevise): int
    {
        return $atterrissage - $budgetRevise;
    }

    /** Écart / budget ≥ seuil % ⇔ écart × 10 000 ≥ seuil × budget (seuil en centièmes de %) : comparaison exacte, sans division. */
    public static function franchit(int $ecart, int $budgetRevise, int $seuilCentiemesDePourcent): bool
    {
        return $ecart * 10000 >= $seuilCentiemesDePourcent * $budgetRevise;
    }
}
