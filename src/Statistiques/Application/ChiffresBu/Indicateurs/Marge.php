<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Application\ChiffresBu\Indicateurs;

use App\Statistiques\Application\ChiffresBu\ContexteNote;
use App\Statistiques\Application\ChiffresBu\Operande;
use App\Statistiques\Domain\MargeBu;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Quantite;

/** Marge sur le chiffre d'affaires produit. Révèle le coût : masquée avec lui. */
final class Marge extends IndicateurAbstrait
{
    public function code(): string
    {
        return 'marge';
    }

    public function ordre(): int
    {
        return 50;
    }

    public function libelle(): string
    {
        return 'Marge';
    }

    public function unite(): string
    {
        return 'pct';
    }

    public function formule(): string
    {
        return MargeBu::FORMULE;
    }

    public function source(): string
    {
        return 'temps';
    }

    public function description(): string
    {
        return 'Marge sur le chiffre d\'affaires produit';
    }

    public function revelerCout(): bool
    {
        return true;
    }

    public function valeur(MoisChiffres $mois): ?Quantite
    {
        return $mois->marge();
    }

    public function operandes(MoisChiffres $mois): array
    {
        return [
            new Operande('CA produit', $mois->caProduit(), 'eur'),
            new Operande('Coût des jours produits', $mois->coutDesJoursValorises(), 'eur'),
        ];
    }

    public function note(ContexteNote $contexte): string
    {
        return 'Sur le CA produit' . ($contexte->aDate ? ' à date' : '') . $contexte->precedent;
    }
}
