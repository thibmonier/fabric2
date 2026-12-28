<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\ColonneTri;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetLecture;
use App\Shared\Domain\PerimetreProjets;

/** Lecture des projets en mémoire : le tri par nom est celui de la base, les autres colonnes gardent l'ordre d'insertion. Retient ce qu'on lui a demandé. */
final class LectureEnMemoire implements ProjetLecture
{
    public ?PerimetreProjets $perimetre = null;
    public ?ColonneTri $tri = null;
    public ?bool $descendant = null;
    public ?string $recherche = null;

    /** @param list<ProjetConsomme> $projets */
    public function __construct(private readonly array $projets) {}

    public function lister(PerimetreProjets $perimetre, ColonneTri $tri, bool $descendant, ?string $recherche = null): array
    {
        [$this->perimetre, $this->tri, $this->descendant, $this->recherche] = [$perimetre, $tri, $descendant, $recherche];
        $projets = $this->projets;
        if (ColonneTri::Nom === $tri) {
            usort($projets, static fn(ProjetConsomme $x, ProjetConsomme $y): int => $x->nom <=> $y->nom);
            $projets = $descendant ? array_reverse($projets) : $projets;
        }

        return $projets;
    }

    public function trouver(string $id): ?ProjetConsomme
    {
        foreach ($this->projets as $projet) {
            if ($projet->id === $id) {
                return $projet;
            }
        }

        return null;
    }
}
