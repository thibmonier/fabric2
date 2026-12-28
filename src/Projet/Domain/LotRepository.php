<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Domain;

interface LotRepository
{
    /** Nul si le lot n'existe pas (ou si l'identifiant est mal formé). */
    public function projetIdDuLot(string $lotId): ?string;
}
