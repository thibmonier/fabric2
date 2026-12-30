<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoDejaEnregistre;
use App\Projet\Domain\PointHebdoRepository;

/** Le port des points hebdomadaires, en mémoire : l'unicité (projet, semaine) est tenue comme par la base. */
final class PointsHebdoEnMemoire implements PointHebdoRepository
{
    /** @var list<PointHebdo> */
    public array $points = [];
    /** Lectures groupées des points de la semaine : une seule, quel que soit le nombre de projets. */
    public int $lecturesGroupees = 0;

    public function identifiantSuivant(): string
    {
        return \sprintf('0194f1c2-0004-7000-8000-%012d', \count($this->points) + 1);
    }

    public function ajouter(PointHebdo $point): void
    {
        $existant = $this->deLaSemaine($point->projetId, $point->semaine);
        null === $existant || throw new PointHebdoDejaEnregistre($existant);
        $this->points[] = $point;
    }

    public function deLaSemaine(string $projetId, \DateTimeImmutable $semaine): ?PointHebdo
    {
        foreach ($this->points as $point) {
            if ($point->projetId === $projetId && $point->semaine == $semaine) {
                return $point;
            }
        }

        return null;
    }

    public function precedent(string $projetId, \DateTimeImmutable $avant): ?PointHebdo
    {
        $anterieurs = array_filter($this->points, static fn(PointHebdo $p): bool => $p->projetId === $projetId && $p->semaine < $avant);
        usort($anterieurs, static fn(PointHebdo $a, PointHebdo $b): int => $b->semaine <=> $a->semaine);

        return $anterieurs[0] ?? null;
    }

    public function historique(string $projetId): array
    {
        $points = array_values(array_filter($this->points, static fn(PointHebdo $p): bool => $p->projetId === $projetId));
        usort($points, static fn(PointHebdo $a, PointHebdo $b): int => $b->semaine <=> $a->semaine);

        return $points;
    }

    public function projetsAvecPoint(array $projetIds, \DateTimeImmutable $semaine): array
    {
        $ids = [];
        foreach ($this->points as $point) {
            $point->semaine == $semaine && \in_array($point->projetId, $projetIds, true) && $ids[] = $point->projetId;
        }

        return array_values(array_unique($ids));
    }

    public function deLaSemaineDesProjets(array $projetIds, \DateTimeImmutable $semaine): array
    {
        ++$this->lecturesGroupees;
        $points = [];
        foreach ($this->points as $point) {
            $point->semaine == $semaine && \in_array($point->projetId, $projetIds, true) && $points[$point->projetId] = $point;
        }

        return $points;
    }
}
