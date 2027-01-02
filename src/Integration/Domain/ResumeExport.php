<?php

declare(strict_types=1);

// Story: US-067

namespace App\Integration\Domain;

/**
 * Ce que l'export « people » de Float dit de lui-même : lu en entier avant tout dépôt, il sert au résumé de l'écran Imports.
 * Les semaines sont des lundis AAAA-MM-JJ ; `affectations` et `absences` comptent les lignes qui seront importées.
 */
final readonly class ResumeExport
{
    public function __construct(
        public string $organisation,
        public \DateTimeImmutable $exporteLe,
        public string $premiereSemaine,
        public string $derniereSemaine,
        public int $semaines,
        public int $personnes,
        public int $affectations,
        public int $absences,
    ) {}
}
