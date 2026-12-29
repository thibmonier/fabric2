<?php

declare(strict_types=1);

// Story: US-012

namespace App\Projet\Domain;

/** Niveau d'un axe et statut global : vert, orange, rouge (libellés des maquettes : sous contrôle, à surveiller, critique). */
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
