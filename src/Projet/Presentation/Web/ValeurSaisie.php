<?php

declare(strict_types=1);

// Story: US-033

namespace App\Projet\Presentation\Web;

/**
 * Compare la valeur tapée à la valeur enregistrée d'un lot. Même règle que le contrôleur Stimulus `raf-modifie`
 * (assets/controllers/raf_modifie_logique.js) : le bouton « Enregistrer » ne s'active que si la valeur change.
 */
final class ValeurSaisie
{
    public static function differe(string $saisie, ?string $enregistree): bool
    {
        $saisie = trim($saisie);
        if ('' === $saisie) {
            return false;
        }

        return null === $enregistree || self::normaliser($saisie) !== self::normaliser($enregistree);
    }

    /** « 42.50 » devient « 42,5 » : la valeur enregistrée comme on la saisit, sans zéros inutiles. */
    public static function enSaisie(string $jours): string
    {
        if (str_contains($jours, '.')) {
            $jours = rtrim(rtrim($jours, '0'), '.');
        }

        return str_replace('.', ',', $jours);
    }

    private static function normaliser(string $valeur): string
    {
        $valeur = str_replace(',', '.', trim($valeur));

        return is_numeric($valeur) ? (string) (float) $valeur : $valeur;
    }
}
