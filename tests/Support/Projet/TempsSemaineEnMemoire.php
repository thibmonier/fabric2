<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\TempsSemaineLecture;

final class TempsSemaineEnMemoire implements TempsSemaineLecture
{
    public ?\DateTimeImmutable $lundi = null;

    /** @param array<string, array{saisis: string, attendus: string}> $lignes */
    public function __construct(private readonly array $lignes) {}

    public function parProjet(array $projetIds, \DateTimeImmutable $lundi): array
    {
        $this->lundi = $lundi;

        return array_intersect_key($this->lignes, array_flip($projetIds));
    }
}
