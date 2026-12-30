<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Domain;

/** TJM réalisé = CA produit ÷ jours facturables des projets valorisés (ADR-009). */
final class TjmRealise
{
    public const string FORMULE = "CA produit ÷ jours facturables des projets valorisés";

    public static function calculer(?Quantite $caProduit, Quantite $joursValorises): ?Quantite
    {
        if (null === $caProduit || $joursValorises->estNul() || $joursValorises->estNegatif()) {
            return null;
        }

        return $caProduit->proportion(Quantite::depuis("1"), $joursValorises);
    }
}
