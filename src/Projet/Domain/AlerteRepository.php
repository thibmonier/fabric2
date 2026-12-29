<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Domain;

interface AlerteRepository
{
    /** @return list<Alerte> */
    public function ouvertesDuProjet(string $projetId): array;

    public function identifiantSuivant(): string;

    public function ouvrir(Alerte $alerte): void;

    public function changerNiveau(string $id, NiveauAlerte $niveau): void;

    public function clore(string $id, \DateTimeImmutable $le): void;
}
