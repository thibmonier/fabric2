<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Domain;

/** Port : santé calculée stockée avec le fait quotidien du projet (colonne sante_calculee, ADR-008). */
interface SanteProjets
{
    public function enregistrer(string $projetId, \DateTimeImmutable $jour, StatutCalcule $sante): void;

    /**
     * La santé du dernier fait de chaque projet ; un projet jamais évalué est absent du résultat (santé « non évaluée », jamais verte par défaut).
     *
     * @param list<string> $projetIds
     *
     * @return array<string, StatutCalcule>
     */
    public function dernieres(array $projetIds): array;
}
