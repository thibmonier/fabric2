<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Domain\Ia;

/** Plafond d'appels au fournisseur : vingt par jour et par profil (IAG-06). */
final readonly class PlafondAppelsIa
{
    public const int PAR_JOUR = 20;

    /** @throws PlafondIaAtteint */
    public static function exigerSousLePlafond(int $appelsDuJour): void
    {
        $appelsDuJour < self::PAR_JOUR || throw new PlafondIaAtteint(\sprintf('Le plafond de %d synthèses par jour est atteint : réessayez demain.', self::PAR_JOUR));
    }
}
