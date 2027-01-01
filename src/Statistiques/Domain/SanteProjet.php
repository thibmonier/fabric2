<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Domain;

/** Santé calculée d'un projet (fait quotidien, ADR-008) : la valeur stockée est la couleur, le libellé celui des maquettes. */
enum SanteProjet: string
{
    case Critique = 'rouge';
    case ASurveiller = 'orange';
    case SousControle = 'vert';

    public function libelle(): string
    {
        return match ($this) {
            self::Critique => 'Critique',
            self::ASurveiller => 'À surveiller',
            self::SousControle => 'Sous contrôle',
        };
    }

    public function gravite(): int
    {
        return match ($this) {
            self::SousControle => 0,
            self::ASurveiller => 1,
            self::Critique => 2,
        };
    }
}
