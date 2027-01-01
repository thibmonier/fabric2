<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Domain;

interface BesoinRepository
{
    public function identifiantSuivant(): string;

    public function ajouter(Besoin $besoin): void;

    public function supprimer(string $id): void;

    public function parId(string $id): ?Besoin;

    /** @return list<Besoin> besoins déclarés du projet, début le plus proche d'abord */
    public function duProjet(string $projetId): array;
}
