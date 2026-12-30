<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Domain;

/** Nombres à deux décimales manipulés en centièmes entiers (jamais un flottant) : jours, pourcentages. */
final class Centiemes
{
    /** @throws \InvalidArgumentException si le texte n'est pas un décimal avec un point */
    public static function depuis(string $texte): int
    {
        if (1 !== preg_match('/^(?<signe>-)?(?<entier>\d+)(?:\.(?<decimales>\d{1,2}))?$/', trim($texte), $p)) {
            throw new \InvalidArgumentException(\sprintf('« %s » n\'est pas un nombre décimal (avec un point).', $texte));
        }
        $valeur = (int) ($p['entier'] . str_pad($p['decimales'] ?? '', 2, '0'));

        return '-' === $p['signe'] ? -$valeur : $valeur;
    }

    public static function texte(int $centiemes): string
    {
        return \sprintf('%s%d.%02d', $centiemes < 0 ? '-' : '', intdiv(abs($centiemes), 100), abs($centiemes) % 100);
    }
}
