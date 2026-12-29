<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Application\Echeancier;

/** Somme de montants décimaux en texte, en centimes entiers : jamais de flottant sur un montant. */
final class Cents
{
    /** @param list<string> $montants « 14400.50 », « 130 » (deux décimales au plus, validé à l'import) */
    public static function somme(array $montants): string
    {
        $total = 0;
        foreach ($montants as $montant) {
            [$entier, $decimales] = explode('.', $montant . '.') + [1 => ''];
            $total += (int) $entier * 100 + (int) str_pad($decimales, 2, '0');
        }

        return \sprintf('%d.%02d', intdiv($total, 100), $total % 100);
    }
}
