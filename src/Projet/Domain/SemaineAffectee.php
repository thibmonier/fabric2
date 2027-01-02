<?php

declare(strict_types=1);

// Story: US-061

namespace App\Projet\Domain;

/** Jours affectés à un projet une semaine (désignée par son lundi), en centièmes de jour : fermes et provisoires, toutes personnes confondues. */
final readonly class SemaineAffectee
{
    public function __construct(public \DateTimeImmutable $lundi, public int $ferme, public int $provisoire) {}

    /**
     * Regroupe les affectations par semaine (lundi), fermes et provisoires additionnés en centièmes.
     *
     * @param iterable<AffectationSemaine> $affectations
     *
     * @return list<self>
     */
    public static function depuis(iterable $affectations): array
    {
        $parSemaine = [];
        foreach ($affectations as $a) {
            $cle = $a->semaine->format('Y-m-d');
            $cumul = $parSemaine[$cle] ?? [$a->semaine, 0, 0];
            NatureAffectation::Ferme === $a->nature ? $cumul[1] += Centiemes::depuis($a->jours) : $cumul[2] += Centiemes::depuis($a->jours);
            $parSemaine[$cle] = $cumul;
        }

        return array_values(array_map(static fn(array $c): self => new self($c[0], $c[1], $c[2]), $parSemaine));
    }

    public function total(): int
    {
        return $this->ferme + $this->provisoire;
    }
}
