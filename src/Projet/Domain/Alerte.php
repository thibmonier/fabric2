<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Domain;

/** Alerte ouverte sur une échéance ; une alerte close n'existe plus pour le métier (elle reste en base avec sa date de clôture). */
final readonly class Alerte
{
    public function __construct(
        public string $id,
        public string $projetId,
        public string $echeanceId,
        public string $regle,
        public NiveauAlerte $niveau,
        public \DateTimeImmutable $ouverteLe,
    ) {}
}
