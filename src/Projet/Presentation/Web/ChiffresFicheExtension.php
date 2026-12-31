<?php

declare(strict_types=1);

// Story: US-040, US-042

namespace App\Projet\Presentation\Web;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Nombres de la fiche projet comme la maquette : jours entiers, euros sans centimes, pourcentages à une décimale.
 * Affichage seulement : les calculs et l'API gardent leur précision. Milliers et unités sont insécables, un montant ne se coupe jamais en fin de ligne.
 */
final class ChiffresFicheExtension extends AbstractExtension
{
    private const string INSECABLE = "\u{A0}";

    public function getFilters(): array
    {
        return [
            new TwigFilter('jours_entiers', self::joursEntiers(...)),
            new TwigFilter('jours_dans_texte', self::joursDansTexte(...)),
            new TwigFilter('euros', self::euros(...)),
            new TwigFilter('pourcentage', self::pourcentage(...)),
            new TwigFilter('nombre_fiche', self::nombre(...)),
        ];
    }

    /** « 99.99 » devient « 100 » (« 100 j » avec l'unité) : la précision reste dans les calculs, l'écran dit l'ordre de grandeur. */
    public static function joursEntiers(string|int|float $jours, bool $avecUnite = false): string
    {
        return self::nombre($jours, 0) . ($avecUnite ? self::INSECABLE . 'j' : '');
    }

    /** « 99,99 j » devient « 100 j » dans un texte d'alerte (valeur, seuil, phrase) : seuls les nombres suivis de l'unité « j » sont arrondis. */
    public static function joursDansTexte(string $texte): string
    {
        return preg_replace_callback(
            '/(?<![\d,])(\d{1,3}(?:[ \x{A0}]\d{3})+|\d+),(\d{1,2})(?=[ \x{A0}]j(?![\p{L}\d]))/u',
            static fn(array $m): string => self::nombre(preg_replace('/\D/u', '', $m[1]) . '.' . $m[2], 0),
            $texte,
        ) ?? $texte;
    }

    /** « 122880.40 » devient « 122 880 € » (espaces insécables). */
    public static function euros(string|int|float $montant): string
    {
        return self::nombre($montant, 0) . self::INSECABLE . '€';
    }

    /** Une décimale par défaut (« 27,9 % ») ; `zerosInutiles` : « 60 % » et non « 60,0 % » ; `signe` : « +12,5 % », le signe est toujours dit. */
    public static function pourcentage(string|int|float $valeur, int $decimales = 1, bool $zerosInutiles = false, bool $signe = false): string
    {
        $texte = self::nombre($valeur, $decimales);
        if ($zerosInutiles && $decimales > 0) {
            $texte = rtrim(rtrim($texte, '0'), ',');
        }
        if ($signe && (float) $valeur > 0 && !str_starts_with($texte, '−')) {
            $texte = '+' . $texte;
        }

        return $texte . self::INSECABLE . '%';
    }

    /** Nombre français arrondi au plus proche, vrai signe moins ; « −0 » n'existe pas. */
    public static function nombre(string|int|float $valeur, int $decimales = 1): string
    {
        $arrondi = round((float) $valeur, $decimales);
        $texte = number_format(abs($arrondi), $decimales, ',', self::INSECABLE);

        return ($arrondi < 0 ? '−' : '') . $texte;
    }
}
