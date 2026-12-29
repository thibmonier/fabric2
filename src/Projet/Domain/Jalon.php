<?php

declare(strict_types=1);

// Story: US-013

namespace App\Projet\Domain;

/** Jalon d'un projet. `datePrecedente` est la date avant le dernier décalage (absente tant que le jalon n'a pas bougé). */
final readonly class Jalon
{
    public function __construct(
        public string $id,
        public string $projetId,
        public string $libelle,
        public \DateTimeImmutable $datePrevue,
        public ?\DateTimeImmutable $datePrecedente,
    ) {}
}
