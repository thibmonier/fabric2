<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use App\Statistiques\Domain\Quantite;

/** Conversion des valeurs brutes de PostgreSQL (texte, entier) vers le domaine : un type inattendu est une erreur, jamais un zéro. */
final class Valeurs
{
    public static function quantite(mixed $valeur): ?Quantite
    {
        return null === $valeur ? null : Quantite::depuis(\is_scalar($valeur) ? (string) $valeur : throw new \UnexpectedValueException('Nombre attendu.'));
    }

    public static function exiger(mixed $valeur): Quantite
    {
        return self::quantite($valeur) ?? throw new \UnexpectedValueException('Nombre attendu.');
    }

    public static function entier(mixed $valeur): int
    {
        return \is_int($valeur) ? $valeur : throw new \UnexpectedValueException('Entier attendu.');
    }
}
