<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\Risque;
use App\Projet\Domain\RisqueRepository;

/** Le port des risques, en mémoire. */
final class RisquesEnMemoire implements RisqueRepository
{
    /** @var array<string, Risque> */
    public array $risques = [];
    /** @var list<string> projets verrouillés, dans l'ordre */
    public array $verrous = [];

    public function identifiantSuivant(): string
    {
        return \sprintf('0194f1c2-0010-7000-8000-%012d', \count($this->risques) + 1);
    }

    public function verrouillerProjet(string $projetId): void
    {
        $this->verrous[] = $projetId;
    }

    public function nombreOuverts(string $projetId): int
    {
        return \count($this->ouvertsDuProjet($projetId));
    }

    public function ajouter(Risque $risque): void
    {
        $this->risques[$risque->id] = $risque;
    }

    public function mettreAJour(Risque $risque): void
    {
        $this->risques[$risque->id] = $risque;
    }

    public function parId(string $id): ?Risque
    {
        return $this->risques[$id] ?? null;
    }

    public function ouvertsDuProjet(string $projetId): array
    {
        $ouverts = array_values(array_filter($this->risques, static fn(Risque $r): bool => $r->projetId === $projetId && $r->estOuvert()));
        usort($ouverts, static fn(Risque $a, Risque $b): int => [$a->echeance, $a->id] <=> [$b->echeance, $b->id]);

        return $ouverts;
    }
}
