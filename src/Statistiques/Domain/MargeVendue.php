<?php

declare(strict_types=1);

// Story: US-008

namespace App\Statistiques\Domain;

/** Marge vendue = (montant du contrat − coût prévu) / montant du contrat (CDC §10). Formule unique : écran, API et alertes l'appellent. */
final class MargeVendue
{
    public const string FORMULE = '(montant_contrat - cout_prevu) / montant_contrat';

    /** @return ?Quantite pourcentage, ou null si le montant est absent ou nul (jamais de division par zéro) ou si le coût prévu manque */
    public static function pourcentage(?Quantite $montant, ?Quantite $coutPrevu): ?Quantite
    {
        if (null === $montant || $montant->estNul() || null === $coutPrevu) {
            return null;
        }

        return Quantite::depuis($montant->moins($coutPrevu)->enPourcentDe($montant));
    }
}
