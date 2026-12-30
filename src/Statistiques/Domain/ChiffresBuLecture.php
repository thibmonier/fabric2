<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Domain;

/** Port de lecture des chiffres bruts de la BU : le droit (BuVoter) et le masquage sont l'affaire de l'appelant. */
interface ChiffresBuLecture
{
    /**
     * Les données de chaque période, dans l'ordre reçu ; une période sans aucune donnée importée revient vide (MoisChiffres::vide).
     *
     * @param list<Periode> $periodes
     *
     * @return list<MoisChiffres>
     */
    public function chiffres(array $periodes): array;

    /**
     * Date du dernier import appliqué de chaque source (temps, affectations, absences, echeances) ; nulle si la source n'a jamais été importée.
     *
     * @return array<string, ?\DateTimeImmutable>
     */
    public function fraicheurs(): array;
}
