<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Application\ChiffresBu\Indicateurs;

use App\Statistiques\Application\ChiffresBu\ContexteNote;
use App\Statistiques\Application\ChiffresBu\Operande;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Quantite;

/** Part des jours ouvrés passés en congés. */
final class Conges extends IndicateurAbstrait
{
    public function code(): string
    {
        return 'conges';
    }

    public function ordre(): int
    {
        return 30;
    }

    public function libelle(): string
    {
        return 'Congés';
    }

    public function unite(): string
    {
        return 'pct';
    }

    public function formule(): string
    {
        return 'jours de congés ÷ (personnes facturables × jours ouvrés)';
    }

    public function source(): string
    {
        return 'absences';
    }

    public function description(): string
    {
        return 'Part des jours ouvrés passés en congés';
    }

    public function valeur(MoisChiffres $mois): ?Quantite
    {
        return $mois->conges();
    }

    public function operandes(MoisChiffres $mois): array
    {
        return [new Operande('Jours de congés', $mois->conges, 'j'), new Operande('Jours ouvrés de l\'effectif', $mois->disponible?->plus($mois->conges), 'j')];
    }

    public function note(ContexteNote $contexte): string
    {
        return 'Part des jours ouvrés' . ($contexte->aDate ? ', à date' : '');
    }

    public function precision(): array
    {
        return ['Jours ouvrés de l\'effectif', 'Effectif × jours ouvrés écoulés (congés : source Float).'];
    }
}
