<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Application\ChiffresBu\Indicateurs;

use App\Statistiques\Application\ChiffresBu\ContexteNote;
use App\Statistiques\Application\ChiffresBu\Operande;
use App\Statistiques\Domain\CaProduit as FormuleCaProduit;
use App\Statistiques\Domain\CiblesBu;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Quantite;

/** Chiffre d'affaires produit sur le mois, face à une fourchette. Révèle le coût (CA − marge) : masqué avec lui. */
final class CaProduit extends IndicateurAbstrait
{
    public function code(): string
    {
        return 'ca_produit';
    }

    public function ordre(): int
    {
        return 40;
    }

    public function libelle(): string
    {
        return 'CA produit';
    }

    public function unite(): string
    {
        return 'eur';
    }

    public function formule(): string
    {
        return FormuleCaProduit::FORMULE;
    }

    public function source(): string
    {
        return 'temps';
    }

    public function description(): string
    {
        return 'Chiffre d\'affaires produit sur le mois';
    }

    public function revelerCout(): bool
    {
        return true;
    }

    public function cible(CiblesBu $cibles): array
    {
        return [$cibles->caProduitMin, $cibles->caProduitMax];
    }

    public function valeur(MoisChiffres $mois): ?Quantite
    {
        return $mois->caProduit();
    }

    public function operandes(MoisChiffres $mois): array
    {
        return [new Operande('Projets valorisés', Quantite::depuis((string) $mois->nombreDeProjetsValorises()), 'n')];
    }

    public function note(ContexteNote $contexte): string
    {
        return ($contexte->aDate ? 'Mois en cours, à date' : 'Mois clos') . $contexte->precedent;
    }

    public function enKiloEuros(): bool
    {
        return true;
    }
}
