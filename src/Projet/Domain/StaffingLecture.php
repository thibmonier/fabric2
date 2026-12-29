<?php

declare(strict_types=1);

// Story: US-010

namespace App\Projet\Domain;

/** Port de lecture du staffing ; le droit PROJET_VOIR est exigé par l'appelant. */
interface StaffingLecture
{
    /** @return list<AffectationSemaine> du projet, dont la semaine est comprise entre les deux lundis (inclus) */
    public function affectations(string $projetId, \DateTimeImmutable $debut, \DateTimeImmutable $fin): array;

    /**
     * @param list<string> $collaborateurIds
     *
     * @return list<AbsenceSemaine>
     */
    public function absences(array $collaborateurIds, \DateTimeImmutable $debut, \DateTimeImmutable $fin): array;
}
