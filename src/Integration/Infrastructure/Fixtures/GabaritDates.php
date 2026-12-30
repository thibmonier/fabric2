<?php

declare(strict_types=1);

// Story: US-008

namespace App\Integration\Infrastructure\Fixtures;

/**
 * Les CSV du jeu fictif datent leurs lignes par rapport à la semaine de chargement : {S0} est le lundi de la semaine de référence,
 * {S-3} celui trois semaines avant, {S0+4} le vendredi de la semaine. La démonstration reste ainsi vraie quel que soit le jour du chargement.
 */
final class GabaritDates
{
    public static function resoudre(string $contenu, \DateTimeImmutable $reference): string
    {
        $lundi = $reference->setTimezone(new \DateTimeZone('Europe/Paris'))->modify('monday this week');

        return preg_replace_callback(
            '/\{S([+-]?\d+)(?:\+(\d+))?\}/',
            static fn(array $jeton): string => $lundi->modify(\sprintf('%+d weeks', (int) $jeton[1]))->modify(\sprintf('+%d days', (int) ($jeton[2] ?? 0)))->format('Y-m-d'),
            $contenu,
        ) ?? throw new \RuntimeException('Résolution des dates impossible.');
    }
}
