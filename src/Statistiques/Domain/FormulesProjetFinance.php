<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

/** Les formules existantes (CaProduit, CarnetCommandes, marges de l'US-008) appliquées à un projet de l'écran Finance : aucune formule nouvelle, ADR-012. */
final class FormulesProjetFinance
{
    public static function produit(ProjetFinance $p): ?Quantite
    {
        return CaProduit::deProjet($p->montant, $p->budgetJours, $p->joursPeriode);
    }

    public static function carnet(ProjetFinance $p): ?Quantite
    {
        return CarnetCommandes::deProjet($p->montant, $p->consomme, $p->resteAFaire);
    }

    public static function margeVendue(ProjetFinance $p): ?Quantite
    {
        return MargeVendue::pourcentage($p->montant, $p->coutPrevu);
    }

    public static function margeATerminaison(ProjetFinance $p): ?Quantite
    {
        return MargeATerminaison::pourcentage($p->montant, $p->coutConsomme, self::coutResteAFaire($p), $p->achats);
    }

    /** Marge à terminaison en euros ; nulle si un coût manque, comme son pourcentage. */
    public static function margeATerminaisonEuros(ProjetFinance $p): ?Quantite
    {
        return MargeATerminaison::montant($p->montant, $p->coutConsomme, self::coutResteAFaire($p), $p->achats);
    }

    public static function margeVendueEuros(ProjetFinance $p): ?Quantite
    {
        return null === $p->coutPrevu ? null : $p->montant->moins($p->coutPrevu);
    }

    /** Marge perdue en euros : l'écart positif entre marge vendue et marge à terminaison appliqué au contrat ; une marge qui dépasse la vendue ne perd rien. */
    public static function margePerdue(ProjetFinance $p, Quantite $ecartPoints): Quantite
    {
        return $ecartPoints->estNegatif() ? Quantite::zero() : $p->montant->proportion($ecartPoints, Quantite::depuis('100'));
    }

    /** Écart de marge en euros, signé : négatif quand la marge à terminaison passe sous la vendue (la perte), positif au-dessus. */
    public static function ecartEuros(ProjetFinance $p, Quantite $ecartPoints): Quantite
    {
        return $p->montant->proportion(Quantite::zero()->moins($ecartPoints), Quantite::depuis('100'));
    }

    private static function coutResteAFaire(ProjetFinance $p): ?Quantite
    {
        return CoutResteAFaire::valoriser($p->resteAFaire, $p->coutConsomme, $p->consomme);
    }
}
