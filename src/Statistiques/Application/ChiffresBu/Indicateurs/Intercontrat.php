<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Application\ChiffresBu\Indicateurs;

use App\Statistiques\Application\ChiffresBu\ContexteNote;
use App\Statistiques\Application\ChiffresBu\Operande;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Quantite;

/** Part des jours disponibles sans affectation. */
final class Intercontrat extends IndicateurAbstrait
{
    public function code(): string
    {
        return 'intercontrat';
    }

    public function ordre(): int
    {
        return 20;
    }

    public function libelle(): string
    {
        return 'Intercontrat';
    }

    public function unite(): string
    {
        return 'pct';
    }

    public function formule(): string
    {
        return 'max(0, jours disponibles − jours affectés en ferme ou en provisoire) ÷ jours disponibles';
    }

    public function source(): string
    {
        return 'affectations';
    }

    public function description(): string
    {
        return 'Part des jours disponibles sans affectation';
    }

    public function valeur(MoisChiffres $mois): ?Quantite
    {
        return $mois->intercontrat();
    }

    public function operandes(MoisChiffres $mois): array
    {
        $sansAffectation = null === $mois->affectes || null === $mois->disponibleStaffe ? null : $mois->disponibleStaffe->moins($mois->affectes);

        return [
            new Operande('Jours sans affectation', $sansAffectation?->estNegatif() ? Quantite::zero() : $sansAffectation, 'j'),
            new Operande('Jours disponibles des semaines staffées', $mois->disponibleStaffe, 'j'),
        ];
    }

    public function note(ContexteNote $contexte): string
    {
        return 'Part des jours disponibles sans affectation' . $contexte->precedent;
    }

    public function precision(): array
    {
        return ['Jours disponibles', 'Effectif × jours ouvrés des semaines staffées, moins les congés (source Float).'];
    }
}
