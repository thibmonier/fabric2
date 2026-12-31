<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Application\ChiffresBu\Indicateurs;

use App\Statistiques\Application\ChiffresBu\ContexteNote;
use App\Statistiques\Application\ChiffresBu\Operande;
use App\Statistiques\Application\ChiffresBu\SousLigne;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Quantite;

/** Échéances facturées dans le mois. */
final class FacturationDuMois extends IndicateurAbstrait
{
    public function code(): string
    {
        return 'facturation';
    }

    public function ordre(): int
    {
        return 80;
    }

    public function libelle(): string
    {
        return 'Facturation du mois';
    }

    public function unite(): string
    {
        return 'eur';
    }

    public function formule(): string
    {
        return 'Σ des échéances facturées ou encaissées dont la date de facturation est dans le mois';
    }

    public function source(): string
    {
        return 'echeances';
    }

    public function description(): string
    {
        return 'Échéances facturées dans le mois';
    }

    public function valeur(MoisChiffres $mois): ?Quantite
    {
        return $mois->facturation();
    }

    public function operandes(MoisChiffres $mois): array
    {
        return [new Operande('Échéances facturées', $mois->facturation(), 'eur')];
    }

    public function note(ContexteNote $contexte): string
    {
        return $contexte->sousLigne ?? 'Échéances facturées dans le mois';
    }

    public function sousLigne(MoisChiffres $mois): ?SousLigne
    {
        if (null === $mois->complements) {
            return null;
        }
        $prevu = $mois->complements->prevu;
        if (null === $prevu || $prevu->estNul()) {
            return new SousLigne('Aucune échéance prévue', ['prevuDuMois' => null, 'pourcentageADate' => null]);
        }
        $pourcentage = ($mois->facturation() ?? Quantite::zero())->enPourcentDe($prevu);

        return new SousLigne(
            number_format((float) $prevu->enTexte(), 0, ',', ' ') . ' € prévus au mois · ' . number_format((float) $pourcentage, 0, ',', ' ') . ' % à date',
            ['prevuDuMois' => $prevu->enTexte(), 'pourcentageADate' => $pourcentage],
        );
    }
}
