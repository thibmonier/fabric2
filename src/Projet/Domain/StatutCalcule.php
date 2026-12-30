<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Domain;

/** Santé d'un projet calculée par le moteur d'alertes : le niveau le plus grave de ses alertes, qu'aucune saisie ne masque (FR-016). */
enum StatutCalcule: string
{
    case Vert = 'vert';
    case Orange = 'orange';
    case Rouge = 'rouge';

    /** @param list<NiveauAlerte> $niveaux */
    public static function depuis(array $niveaux): self
    {
        return match (true) {
            \in_array(NiveauAlerte::Rouge, $niveaux, true) => self::Rouge,
            [] !== $niveaux => self::Orange,
            default => self::Vert,
        };
    }

    public function gravite(): int
    {
        return match ($this) {
            self::Vert => 0,
            self::Orange => 1,
            self::Rouge => 2,
        };
    }

    public function libelle(): string
    {
        return match ($this) {
            self::Vert => 'Sous contrôle',
            self::Orange => 'À surveiller',
            self::Rouge => 'Critique',
        };
    }
}
