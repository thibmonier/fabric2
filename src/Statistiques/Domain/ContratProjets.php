<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Domain;

interface ContratProjets
{
    /** Nul si le projet n'existe pas. */
    public function contrat(string $projetId): ?ContratProjet;
}
