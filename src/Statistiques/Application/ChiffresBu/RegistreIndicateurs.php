<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Application\ChiffresBu;

/** Les indicateurs enregistrés (balise `app.indicateur_bu`), dans l'ordre d'affichage que chacun déclare. */
final readonly class RegistreIndicateurs
{
    /** @var list<Indicateur> */
    private array $indicateurs;

    /** @param iterable<Indicateur> $indicateurs */
    public function __construct(iterable $indicateurs)
    {
        $liste = [...$indicateurs];
        usort($liste, static fn(Indicateur $a, Indicateur $b): int => $a->ordre() <=> $b->ordre());
        $this->indicateurs = $liste;
    }

    /** @return list<Indicateur> */
    public function tous(): array
    {
        return $this->indicateurs;
    }

    public function parCode(string $code): ?Indicateur
    {
        return array_find($this->indicateurs, static fn(Indicateur $i): bool => $i->code() === $code);
    }
}
