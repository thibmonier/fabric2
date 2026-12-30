<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\SanteProjets;
use App\Projet\Domain\StatutCalcule;

/** Santé calculée des projets, en mémoire : la dernière écrite pour chaque projet. */
final class SanteEnMemoire implements SanteProjets
{
    /** @var array<string, StatutCalcule> */
    public array $sante = [];
    public int $ecritures = 0;

    public function enregistrer(string $projetId, \DateTimeImmutable $jour, StatutCalcule $sante): void
    {
        $this->sante[$projetId] = $sante;
        ++$this->ecritures;
    }

    public function dernieres(array $projetIds): array
    {
        return array_intersect_key($this->sante, array_flip($projetIds));
    }
}
