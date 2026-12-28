<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\ContratProjet;
use App\Statistiques\Domain\ContratProjets;

final class ContratsEnMemoire implements ContratProjets
{
    /** @var array<string, ContratProjet> */
    private array $contrats = [];

    public function avec(string $projetId, ContratProjet $contrat): self
    {
        $this->contrats[$projetId] = $contrat;

        return $this;
    }

    public function contrat(string $projetId): ?ContratProjet
    {
        return $this->contrats[$projetId] ?? null;
    }
}
