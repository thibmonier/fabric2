<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Domain;

/** Somme des valeurs connues ; null quand aucune ne l'est (jamais un zéro inventé). */
final class Somme
{
    /** @param list<?Quantite> $valeurs */
    public static function des(array $valeurs): ?Quantite
    {
        $connues = array_values(array_filter($valeurs, static fn(?Quantite $v): bool => null !== $v));

        return [] === $connues ? null : array_reduce($connues, static fn(Quantite $somme, Quantite $v): Quantite => $somme->plus($v), Quantite::zero());
    }
}
