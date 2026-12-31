<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Domain;

/** Port de lecture de l'activité : le droit de voir l'activité de l'entité est exigé par l'appelant. */
interface ActiviteLecture
{
    /**
     * Chaque personne facturable pour chaque lundi de la plage (inclus), les non facturables exclues ; `$profil` restreint aux personnes de ce profil (US-046). Aucun motif d'absence : seulement des jours.
     *
     * @return list<ActivitePersonneSemaine>
     */
    public function personnes(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $profil = null): array;
}
