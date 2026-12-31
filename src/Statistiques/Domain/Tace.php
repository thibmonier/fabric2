<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Domain;

/** TACE = jours facturables saisis ÷ jours disponibles (personnes facturables × jours ouvrés − congés), en pourcentage (CDC § 10, ADR-009). */
final class Tace
{
    public const string FORMULE = "jours facturables saisis ÷ (personnes facturables × jours ouvrés − jours de congés)";

    /** @return ?Quantite pourcentage, null sans jour disponible : jamais un taux inventé */
    public static function calculer(Quantite $joursFacturables, Quantite $joursDisponibles): ?Quantite
    {
        if ($joursDisponibles->estNul() || $joursDisponibles->estNegatif()) {
            return null;
        }

        return Quantite::depuis($joursFacturables->enPourcentDe($joursDisponibles));
    }
}
