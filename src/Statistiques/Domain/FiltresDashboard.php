<?php

declare(strict_types=1);

// Story: US-058

namespace App\Statistiques\Domain;

/**
 * Validation commune des filtres des trois dashboards (Projets, Staffing, Finance) : client, type de projet et chef de projet, chacun dans une liste fermée.
 * Une valeur vide est un filtre absent ; une valeur hors liste lève `\InvalidArgumentException` (404 sur l'écran, 422 RFC 9457 sur l'API).
 */
final class FiltresDashboard
{
    /** Types connus des projets importés (règle d'import) : aucun filtre n'en propose d'autres. */
    public const array TYPES = ['forfait' => 'Forfait', 'regie' => 'Régie'];

    public static function client(?string $valeur): ?string
    {
        $valeur = self::ou($valeur);
        if (null !== $valeur && 1 !== preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $valeur)) {
            throw new \InvalidArgumentException('Client inconnu : un identifiant attendu.');
        }

        return $valeur;
    }

    public static function type(?string $valeur): ?string
    {
        $valeur = self::ou($valeur);
        if (null !== $valeur && !isset(self::TYPES[$valeur])) {
            throw new FiltreInconnu('Type de projet inconnu : forfait ou regie attendu.', 'Type de projet inconnu : ' . implode(' ou ', self::TYPES) . ' attendu.');
        }

        return $valeur;
    }

    public static function chefProjet(?string $valeur): ?string
    {
        $valeur = self::ou($valeur);
        if (null !== $valeur && 1 !== preg_match('/^[A-Za-z0-9._-]{1,40}$/', $valeur)) {
            throw new \InvalidArgumentException('Chef de projet inconnu : un code attendu.');
        }

        return $valeur;
    }

    private static function ou(?string $valeur): ?string
    {
        return '' === $valeur ? null : $valeur;
    }
}
