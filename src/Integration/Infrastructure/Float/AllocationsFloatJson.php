<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Infrastructure\Float;

use App\Integration\Domain\AllocationFloat;
use App\Integration\Domain\FloatIndisponible;

/** Lit une page d'allocations au format de l'API Float (hypothèse documentée dans ADR-010 : le contrat réel reste à confirmer par le PO). */
final class AllocationsFloatJson
{
    /** Statut Float « provisoire » (tentative) ; les autres statuts valent engagement ferme. */
    private const int STATUT_PROVISOIRE = 1;

    /** @return list<AllocationFloat> */
    public static function lire(string $json): array
    {
        try {
            $lignes = json_decode($json, true, 16, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw FloatIndisponible::reponseIllisible();
        }
        if (!\is_array($lignes) || !array_is_list($lignes)) {
            throw FloatIndisponible::reponseIllisible();
        }

        return array_map(self::allocation(...), $lignes);
    }

    private static function allocation(mixed $ligne): AllocationFloat
    {
        if (!\is_array($ligne)) {
            throw FloatIndisponible::reponseIllisible();
        }
        $heures = $ligne['hours'] ?? null;
        $debut = $ligne['start_date'] ?? null;
        $fin = $ligne['end_date'] ?? null;
        if (!\is_int($heures) && !\is_float($heures) || !\is_string($debut) || !\is_string($fin)) {
            throw FloatIndisponible::reponseIllisible();
        }

        return new AllocationFloat(
            self::identifiant($ligne, 'allocation_id'),
            self::identifiant($ligne, 'people_id'),
            self::identifiant($ligne, 'project_id'),
            $debut,
            $fin,
            (float) $heures,
            self::STATUT_PROVISOIRE !== ($ligne['status'] ?? null),
        );
    }

    /** @param array<mixed> $ligne */
    private static function identifiant(array $ligne, string $champ): string
    {
        $valeur = $ligne[$champ] ?? null;

        return (\is_int($valeur) || \is_string($valeur)) && '' !== (string) $valeur ? (string) $valeur : throw FloatIndisponible::reponseIllisible();
    }
}
