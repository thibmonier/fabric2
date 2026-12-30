<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Domain\Ia;

/** Plafond d'appels au fournisseur : vingt par jour et par profil (IAG-06). */
final readonly class PlafondAppelsIa
{
    public const int PAR_JOUR = 20;

    /** La journée se compte à l'heure de Paris : minuit, pour le journal comme pour l'affichage du compteur. */
    public static function debutDeJournee(\DateTimeImmutable $instant): \DateTimeImmutable
    {
        return new \DateTimeImmutable($instant->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'), new \DateTimeZone('Europe/Paris'));
    }

    /** @throws PlafondIaAtteint */
    public static function exigerSousLePlafond(int $appelsDuJour): void
    {
        $appelsDuJour < self::PAR_JOUR || throw new PlafondIaAtteint(\sprintf('Le plafond de %d synthèses par jour est atteint : réessayez demain.', self::PAR_JOUR));
    }
}
