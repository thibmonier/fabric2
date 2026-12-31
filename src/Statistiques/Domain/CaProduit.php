<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Domain;

/** CA produit = pour chaque projet, montant du contrat ÷ budget en jours × jours facturables du mois ; la BU additionne les projets calculables (ADR-009). */
final class CaProduit
{
    public const string FORMULE = "Σ des projets : montant du contrat ÷ budget en jours des lots × jours facturables du mois";

    /** @return ?Quantite euros, null sans budget : un projet non valorisable est écarté, jamais compté à zéro */
    public static function deProjet(Quantite $montant, Quantite $budgetJours, Quantite $joursDuMois): ?Quantite
    {
        if ($budgetJours->estNul() || $budgetJours->estNegatif()) {
            return null;
        }

        return $montant->proportion($joursDuMois, $budgetJours);
    }

    /**
     * @param list<?Quantite> $projets
     *
     * @return ?Quantite null quand aucun projet n'est calculable
     */
    public static function total(array $projets): ?Quantite
    {
        return Somme::des($projets);
    }
}
