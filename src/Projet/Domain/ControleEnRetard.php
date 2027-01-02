<?php

declare(strict_types=1);

// Story: US-056

namespace App\Projet\Domain;

/** Règle de surveillance (ADR-013) : en retard dès 24 h après le dernier contrôle réussi, ou sans aucun contrôle réussi. Pure : l'instant est fourni. */
final readonly class ControleEnRetard
{
    public const int SEUIL_HEURES = 24;

    public static function constate(?\DateTimeImmutable $dernierReussi, \DateTimeImmutable $maintenant): bool
    {
        return null === $dernierReussi || $maintenant >= $dernierReussi->modify(\sprintf('+%d hours', self::SEUIL_HEURES));
    }

    /** Heures entières écoulées depuis le dernier contrôle réussi. */
    public static function heuresDepuis(\DateTimeImmutable $dernierReussi, \DateTimeImmutable $maintenant): int
    {
        return intdiv(max(0, $maintenant->getTimestamp() - $dernierReussi->getTimestamp()), 3600);
    }
}
