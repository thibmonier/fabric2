<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Application\ChiffresBu\Indicateurs;

use App\Statistiques\Application\ChiffresBu\ContexteNote;
use App\Statistiques\Application\ChiffresBu\Operande;
use App\Statistiques\Domain\CiblesBu;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\Tace as FormuleTace;

/** Taux d'activité congés exclus, face à une cible minimale. */
final class Tace extends IndicateurAbstrait
{
    public function code(): string
    {
        return 'tace';
    }

    public function ordre(): int
    {
        return 10;
    }

    public function libelle(): string
    {
        return 'TACE';
    }

    public function unite(): string
    {
        return 'pct';
    }

    public function formule(): string
    {
        return FormuleTace::FORMULE;
    }

    public function source(): string
    {
        return 'temps';
    }

    public function description(): string
    {
        return 'Taux d\'activité congés exclus';
    }

    public function cible(CiblesBu $cibles): array
    {
        return [$cibles->taceMin, null];
    }

    public function valeur(MoisChiffres $mois): ?Quantite
    {
        return $mois->tace();
    }

    public function operandes(MoisChiffres $mois): array
    {
        return [new Operande('Jours facturés', $mois->joursFacturables, 'j'), new Operande('Jours disponibles', $mois->disponible, 'j')];
    }

    public function note(ContexteNote $contexte): string
    {
        return 'Cible ' . $contexte->cible . $contexte->ecart . $contexte->precedent;
    }

    public function precision(): array
    {
        return ['Jours disponibles', 'Effectif × jours ouvrés écoulés, moins les congés (source Float).'];
    }
}
