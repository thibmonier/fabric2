<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

interface ImportRepository
{
    public function prochaineIdentite(): string;

    public function enregistrer(Import $import): void;

    public function parId(string $id): ?Import;

    /** @return list<Import> les plus récents d'abord */
    public function derniers(int $nombre): array;

    /** @param list<ProblemeLigne> $problemes */
    public function ajouterAnomalies(Import $import, array $problemes): void;

    /** @return list<Anomalie> par numéro de ligne */
    public function anomaliesDe(Import $import, int $limite): array;

    public function nombreAnomalies(Import $import): int;
}
