<?php

declare(strict_types=1);

// Story: US-008

namespace App\Statistiques\Domain;

/** Marge à terminaison = (montant − coût consommé − coût du reste à faire − achats) / montant (CDC §10). */
final class MargeATerminaison
{
    public const string FORMULE = '(montant_contrat - cout_consomme - cout_reste_a_faire - achats) / montant_contrat';

    /** @return ?Quantite montant de la marge en euros, ou null si le contrat ou un coût manque : même base que le pourcentage, jamais un zéro inventé */
    public static function montant(?Quantite $montant, ?Quantite $coutConsomme, ?Quantite $coutResteAFaire, Quantite $achats): ?Quantite
    {
        if (null === $montant || null === $coutConsomme || null === $coutResteAFaire) {
            return null;
        }

        return $montant->moins($coutConsomme)->moins($coutResteAFaire)->moins($achats);
    }

    /** @return ?Quantite pourcentage, ou null si le montant est absent ou nul ou si un coût manque (jamais une marge trompeuse) */
    public static function pourcentage(?Quantite $montant, ?Quantite $coutConsomme, ?Quantite $coutResteAFaire, Quantite $achats): ?Quantite
    {
        if (null === $montant || $montant->estNul() || null === $coutConsomme || null === $coutResteAFaire) {
            return null;
        }
        $marge = $montant->moins($coutConsomme)->moins($coutResteAFaire)->moins($achats);

        return Quantite::depuis($marge->enPourcentDe($montant));
    }
}
