<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\Jalon;
use App\Projet\Domain\JalonRepository;

/** Le port des jalons, en mémoire : le prochain jalon d'un projet est le premier à venir. */
final class JalonsEnMemoire implements JalonRepository
{
    /** @var list<Jalon> */
    public array $jalons = [];

    public function avec(Jalon $jalon): self
    {
        $this->jalons[] = $jalon;

        return $this;
    }

    public function prochain(string $projetId, \DateTimeImmutable $depuis): ?Jalon
    {
        $avenir = array_filter($this->jalons, static fn(Jalon $j): bool => $j->projetId === $projetId && $j->datePrevue >= $depuis);
        usort($avenir, static fn(Jalon $a, Jalon $b): int => $a->datePrevue <=> $b->datePrevue);

        return $avenir[0] ?? null;
    }

    public function deplacer(Jalon $jalon, \DateTimeImmutable $nouvelleDate): void
    {
        $this->jalons = array_map(static fn(Jalon $j): Jalon => $j->id === $jalon->id ? new Jalon($j->id, $j->projetId, $j->libelle, $nouvelleDate, $j->datePrevue) : $j, $this->jalons);
    }
}
