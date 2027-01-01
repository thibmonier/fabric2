<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\Besoin;
use App\Projet\Domain\BesoinRepository;

/** Le port des besoins déclarés, en mémoire. */
final class BesoinsDeclaresEnMemoire implements BesoinRepository
{
    /** @var array<string, Besoin> */
    public array $besoins = [];

    public function identifiantSuivant(): string
    {
        return \sprintf('0194f1c2-0007-7000-8000-%012d', \count($this->besoins) + 1);
    }

    public function ajouter(Besoin $besoin): void
    {
        $this->besoins[$besoin->id] = $besoin;
    }

    public function supprimer(string $id): void
    {
        unset($this->besoins[$id]);
    }

    public function parId(string $id): ?Besoin
    {
        return $this->besoins[$id] ?? null;
    }

    public function duProjet(string $projetId): array
    {
        $besoins = array_values(array_filter($this->besoins, static fn(Besoin $b): bool => $b->projetId === $projetId));
        usort($besoins, static fn(Besoin $a, Besoin $b): int => [$a->du, $a->profil] <=> [$b->du, $b->profil]);

        return $besoins;
    }
}
