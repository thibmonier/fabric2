<?php

declare(strict_types=1);

// Story: US-066

namespace App\Statistiques\Domain;

/** Un projet que le nuage « marge selon la dérive » ne place pas, avec la raison (dérive inconnue, marge non calculée ou les deux). */
final readonly class HorsNuage
{
    public function __construct(public string $id, public string $nom, public string $raison) {}

    /** @return ?self nul quand le projet est dans le nuage */
    public static function depuis(ProjetDashboard $projet): ?self
    {
        $deriveInconnue = null === $projet->derive();
        $margeInconnue = null === $projet->margeATerminaison();
        if (!$deriveInconnue && !$margeInconnue) {
            return null;
        }

        $raison = match (true) {
            $deriveInconnue && $margeInconnue => 'dérive inconnue et marge non calculée',
            $deriveInconnue => 'dérive inconnue',
            default => 'marge non calculée',
        };

        return new self($projet->id, $projet->nom, $raison);
    }
}
