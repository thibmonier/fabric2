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

    /** @throws \InvalidArgumentException code hors de critique, a_surveiller ou sous_controle */
    public static function depuisCode(string $code): self
    {
        foreach (self::cases() as $sante) {
            if ($sante->code() === $code) {
                return $sante;
            }
        }

        throw new FiltreInconnu('Santé inconnue : critique, a_surveiller ou sous_controle attendu.', 'Santé inconnue : ' . implode(', ', array_map(static fn(self $s): string => $s->libelle(), self::cases())) . ' attendu.');
    }

    /** Valeur du filtre dans l'adresse et de l'API. */
    public function code(): string
    {
        return match ($this) {
            self::Critique => 'critique',
            self::ASurveiller => 'a_surveiller',
            self::SousControle => 'sous_controle',
        };
    }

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
