<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Domain;

/** Port de lecture des ressources : le droit de voir l'écran « Staffing et ressources » est exigé par l'appelant. */
interface RessourcesLecture
{
    /**
     * Chaque personne facturable pour chaque lundi de la plage (inclus), même sans affectation ; `$profil` restreint aux personnes de ce profil.
     * Aucun motif d'absence : seulement des jours.
     *
     * @return list<OccupationPersonneSemaine>
     */
    public function personnes(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $profil = null): array;

    /** Vrai si au moins une affectation existe sur la plage (tous profils) : sans elle, le staffing n'est sans doute pas importé et aucun taux ne s'affiche. */
    public function affectationsConnues(\DateTimeImmutable $debut, \DateTimeImmutable $fin): bool;

    /** @return list<string> codes des profils des personnes facturables, triés */
    public function profils(): array;
}
