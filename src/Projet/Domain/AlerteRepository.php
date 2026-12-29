<?php

declare(strict_types=1);

// Story: US-009, US-016

namespace App\Projet\Domain;

interface AlerteRepository
{
    /** @return list<Alerte> */
    public function ouvertesDuProjet(string $projetId): array;

    public function identifiantSuivant(): string;

    public function ouvrir(Alerte $alerte): void;

    /** Met à jour une alerte déjà ouverte (niveau, valeur, seuil, explication) sans la rouvrir : sa date d'ouverture est conservée. */
    public function actualiser(string $id, NiveauAlerte $niveau, ?string $valeur, ?string $seuil, ?string $detail): void;

    public function clore(string $id, \DateTimeImmutable $le): void;
}
