<?php

declare(strict_types=1);

// Story: US-061

namespace App\Projet\Domain;

/** Jours affectés à un projet une semaine (désignée par son lundi), en centièmes de jour : fermes et provisoires, toutes personnes confondues. */
final readonly class SemaineAffectee
{
    public function __construct(public \DateTimeImmutable $lundi, public int $ferme, public int $provisoire) {}

    public function total(): int
    {
        return $this->ferme + $this->provisoire;
    }
}
