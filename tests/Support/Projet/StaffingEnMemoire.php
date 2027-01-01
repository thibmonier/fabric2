<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\AbsenceSemaine;
use App\Projet\Domain\AffectationSemaine;
use App\Projet\Domain\StaffingLecture;

/** Le port de lecture du staffing en mémoire, filtré sur la fenêtre demandée comme le fait la base. */
final class StaffingEnMemoire implements StaffingLecture
{
    /** @var list<AffectationSemaine> */
    public array $affectations = [];
    /** @var list<AbsenceSemaine> */
    public array $absences = [];
    /** @var array<string, \DateTimeImmutable> fin prévue (contractuelle) par projet */
    public array $finsPrevues = [];

    public function affectations(string $projetId, \DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        return array_values(array_filter($this->affectations, static fn(AffectationSemaine $a): bool => $a->projetId === $projetId && $a->semaine >= $debut && $a->semaine <= $fin));
    }

    public function absences(array $collaborateurIds, \DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        return array_values(array_filter($this->absences, static fn(AbsenceSemaine $a): bool => \in_array($a->collaborateurId, $collaborateurIds, true) && $a->semaine >= $debut && $a->semaine <= $fin));
    }

    public function finPrevue(string $projetId): ?\DateTimeImmutable
    {
        return $this->finsPrevues[$projetId] ?? null;
    }
}
