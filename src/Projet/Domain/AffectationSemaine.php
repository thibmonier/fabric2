<?php

declare(strict_types=1);

// Story: US-010

namespace App\Projet\Domain;

/** Jours d'une personne sur un projet pour une semaine (désignée par son lundi) ; `jours` est un décimal en texte à deux décimales. */
final readonly class AffectationSemaine
{
    public function __construct(
        public string $projetId,
        public string $collaborateurId,
        public string $nom,
        public ?string $profil,
        public \DateTimeImmutable $semaine,
        public string $jours,
        public NatureAffectation $nature,
    ) {}
}
