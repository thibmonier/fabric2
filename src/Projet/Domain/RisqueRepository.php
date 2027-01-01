<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Domain;

interface RisqueRepository
{
    public function identifiantSuivant(): string;

    /** À appeler dans une transaction : deux déclarations du même projet s'exécutent l'une après l'autre, le plafond est compté sous ce verrou. */
    public function verrouillerProjet(string $projetId): void;

    public function nombreOuverts(string $projetId): int;

    public function ajouter(Risque $risque): void;

    /** Remplace le libellé, la gravité, l'action, le responsable, l'échéance et l'état du risque de même identifiant. */
    public function mettreAJour(Risque $risque): void;

    public function parId(string $id): ?Risque;

    /** @return list<Risque> risques ouverts du projet, échéance la plus proche d'abord */
    public function ouvertsDuProjet(string $projetId): array;
}
