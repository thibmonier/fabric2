<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Domain;

interface LotsDuProjet
{
    /** @return list<LotResume> par libellé */
    public function lots(string $projetId): array;
}
