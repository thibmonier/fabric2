<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Domain;

/** Carnet de commandes = Σ montant du contrat × (1 − avancement), avancement = consommé ÷ (consommé + reste à faire) (CDC § 10, ADR-009). */
final class CarnetCommandes
{
    public const string FORMULE = "Σ des projets : montant du contrat × (1 − avancement), avancement = consommé ÷ (consommé + reste à faire)";

    /** @return ?Quantite euros restant à produire, null sans reste à faire saisi : le projet est écarté du carnet */
    public static function deProjet(Quantite $montant, Quantite $consomme, ?Quantite $resteAFaire): ?Quantite
    {
        if (null === $resteAFaire) {
            return null;
        }
        $atterrissage = $consomme->plus($resteAFaire);

        // Rien de consommé ni à faire : le projet n'a pas commencé, tout son montant reste à produire.
        return $atterrissage->estNul() ? $montant : $montant->proportion($resteAFaire, $atterrissage);
    }

    /** @param list<?Quantite> $projets */
    public static function total(array $projets): ?Quantite
    {
        return Somme::des($projets);
    }
}
