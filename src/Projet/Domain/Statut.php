<?php

declare(strict_types=1);

// Story: US-012, US-016, US-050

namespace App\Projet\Domain;

/**
 * Niveau d'un axe, statut global saisi et santé calculée d'un projet : vert, orange, rouge (libellés des maquettes : sous contrôle, à surveiller, critique).
 * Un seul type pour les trois usages : la santé calculée est le niveau le plus grave des alertes, qu'aucune saisie ne masque (FR-016).
 */
enum Statut: string
{
    case Vert = 'vert';
    case Orange = 'orange';
    case Rouge = 'rouge';

    /** @throws PointHebdoInvalide `champ` désigne le champ fautif */
    public static function depuis(string $texte, string $champ): self
    {
        return self::tryFrom($texte) ?? throw new PointHebdoInvalide($champ, \sprintf('« %s » n\'est pas un statut (vert, orange ou rouge).', $texte));
    }

    /** @param list<NiveauAlerte> $niveaux */
    public static function depuisNiveaux(array $niveaux): self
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
