<?php

declare(strict_types=1);

// Story: US-010

namespace App\Projet\Presentation\Web;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/** `|jours` : « 5.50 » devient « 5,5 », « 5.00 » devient « 5 » (la maquette n'affiche pas de zéros inutiles). Aucune unité : le gabarit ajoute « j ». */
final class JoursExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [new TwigFilter('jours', self::afficher(...))];
    }

    /** Au plus deux décimales, zéros de fin retirés, séparateur de milliers espace, vrai signe moins : la même mise en forme pour la liste, les accueils et le staffing. */
    public static function afficher(string|int|float $jours): string
    {
        $nombre = round((float) $jours, 2);
        $texte = rtrim(rtrim(number_format(abs($nombre), 2, ',', ' '), '0'), ',');

        return ($nombre < 0 ? '−' : '') . $texte;
    }
}
