<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Domain;

/** Marge de la BU = (CA produit − coût des jours produits) ÷ CA produit, en pourcentage (ADR-009). */
final class MargeBu
{
    public const string FORMULE = "(CA produit − coût des jours produits au tarif du profil) ÷ CA produit";

    public static function pourcentage(?Quantite $caProduit, ?Quantite $cout): ?Quantite
    {
        if (null === $caProduit || null === $cout || $caProduit->estNul() || $caProduit->estNegatif()) {
            return null;
        }

        return Quantite::depuis($caProduit->moins($cout)->enPourcentDe($caProduit));
    }
}
