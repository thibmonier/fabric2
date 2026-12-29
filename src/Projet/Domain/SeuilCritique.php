<?php

declare(strict_types=1);

// Story: US-012

namespace App\Projet\Domain;

use App\Shared\Domain\Jours;

/**
 * Seuil critique du projet : consommé strictement supérieur au budget révisé.
 *
 * shortcut : seul seuil évalué, directement ici, en attendant le moteur d'alertes (US-016, StatutCalcule) ;
 * à remplacer par StatutCalcule quand US-016 sera livrée (sprint 5).
 */
final class SeuilCritique
{
    /** Sans budget révisé (ni vendu), il n'y a rien à comparer : le seuil n'est pas franchi. */
    public static function franchi(string $consomme, ?string $budgetRevise): bool
    {
        return null !== $budgetRevise && self::centiemes($consomme) > self::centiemes($budgetRevise);
    }

    private static function centiemes(string $jours): int
    {
        return (int) str_replace('.', '', Jours::depuis($jours)->valeur);
    }
}
