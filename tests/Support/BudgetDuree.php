<?php

declare(strict_types=1);

namespace App\Tests\Support;

/**
 * Budget de durée des tests de performance des lectures DBAL.
 *
 * La couverture (pcov) et les quatre processus de paratest ralentissent chaque requête : un même code a mesuré 202 ms sous couverture
 * et passe sous 200 ms sans elle. Le budget reste strict sans couverture ; sous couverture il est élargi de moitié.
 * shortcut: marge fixe de 50 %, à remplacer par un job de performance sans couverture si les budgets se resserrent.
 */
final class BudgetDuree
{
    public static function millisecondes(float $budget): float
    {
        return self::couvertureActive() ? $budget * 1.5 : $budget;
    }

    private static function couvertureActive(): bool
    {
        return \extension_loaded('pcov') && '1' === \ini_get('pcov.enabled');
    }
}
