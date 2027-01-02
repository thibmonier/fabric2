<?php

declare(strict_types=1);

// Story: US-059

namespace App\Statistiques\Domain;

/**
 * La seule règle de marge perdue d'un projet, partagée par l'accueil du directeur et l'écran Finance (décision du PO du 02/01/2027, ADR-012) :
 * (marge vendue − marge à terminaison) × montant du contrat, en euros, seulement si la marge à terminaison est sous la vendue.
 * Une marge à terminaison supérieure ou égale ne perd rien (jamais un gain) ; une marge absente ne donne aucun chiffre.
 */
final class MargePerduProjet
{
    public static function euros(Quantite $contrat, ?Quantite $vendue, ?Quantite $terminaison): ?Quantite
    {
        if (null === $vendue || null === $terminaison) {
            return null;
        }
        $ecartPoints = $vendue->moins($terminaison);

        return $ecartPoints->estNegatif() ? Quantite::zero() : $contrat->proportion($ecartPoints, Quantite::depuis('100'));
    }
}
