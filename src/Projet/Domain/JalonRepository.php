<?php

declare(strict_types=1);

// Story: US-013

namespace App\Projet\Domain;

interface JalonRepository
{
    /** Le premier jalon du projet dont la date prévue est `$depuis` ou après. */
    public function prochain(string $projetId, \DateTimeImmutable $depuis): ?Jalon;

    /** Le chef de projet décale le jalon : l'ancienne date devient la date précédente. */
    public function deplacer(Jalon $jalon, \DateTimeImmutable $nouvelleDate): void;
}
