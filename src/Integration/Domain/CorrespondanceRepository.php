<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Domain;

interface CorrespondanceRepository
{
    public function prochaineIdentite(): string;

    public function parCle(Source $source, TypeObjet $type, string $cleSource): ?Correspondance;

    public function enregistrer(Correspondance $correspondance): void;

    /** @return list<Correspondance> par source, type puis clé */
    public function toutes(): array;
}
