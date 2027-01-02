<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Domain;

/** Un point du nuage « marge selon la dérive » : abscisse = dérive (%), ordonnée = marge à terminaison (%). Absent dès qu'une des deux valeurs manque. */
final readonly class PointMargeDerive
{
    private function __construct(public string $id, public string $nom, public string $derive, public Quantite $marge) {}

    public static function depuis(ProjetDashboard $projet): ?self
    {
        $derive = $projet->derive();
        $marge = $projet->margeATerminaison();

        return null === $derive || null === $marge ? null : new self($projet->id, $projet->nom, $derive, $marge);
    }
}
