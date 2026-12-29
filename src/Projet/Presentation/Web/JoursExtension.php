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

    public static function afficher(string $jours): string
    {
        return str_replace('.', ',', rtrim(rtrim($jours, '0'), '.'));
    }
}
