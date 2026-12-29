<?php

declare(strict_types=1);

// Story: US-010

namespace App\Projet\Domain;

/** Jours d'absence d'une personne sur une semaine. Aucun motif : il n'existe ni dans ce type ni en base. */
final readonly class AbsenceSemaine
{
    public function __construct(public string $collaborateurId, public \DateTimeImmutable $semaine, public string $jours) {}
}
