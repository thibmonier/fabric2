<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Domain;

/** Historique en ajout seul : aucune méthode ne modifie ni ne supprime une saisie. */
interface ResteAFaireRepository
{
    public function identifiantSuivant(): string;

    public function ajouter(ResteAFaire $saisie): void;

    /** @return list<ResteAFaire> les saisies du lot, la plus récente en premier */
    public function historique(string $lotId): array;

    /** Date de la dernière saisie sur un lot du projet ; nulle si aucun reste à faire n'a jamais été saisi. */
    public function derniereSaisieDuProjet(string $projetId): ?\DateTimeImmutable;
}
