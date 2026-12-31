<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Application\ChiffresBu\Indicateurs;

use App\Statistiques\Application\ChiffresBu\ContexteNote;
use App\Statistiques\Application\ChiffresBu\Operande;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\TjmRealise as FormuleTjm;

/** TJM moyen réalisé : CA produit par jour valorisé. */
final class TjmRealise extends IndicateurAbstrait
{
    public function code(): string
    {
        return 'tjm_realise';
    }

    public function ordre(): int
    {
        return 60;
    }

    public function libelle(): string
    {
        return 'TJM réalisé';
    }

    public function unite(): string
    {
        return 'eur';
    }

    public function formule(): string
    {
        return FormuleTjm::FORMULE;
    }

    public function source(): string
    {
        return 'temps';
    }

    public function description(): string
    {
        return 'TJM moyen réalisé : CA produit par jour facturé';
    }

    /** Le TJM × ses jours valorisés redonne le CA produit : il se masque avec lui. */
    public function revelerCout(): bool
    {
        return true;
    }

    public function valeur(MoisChiffres $mois): ?Quantite
    {
        return $mois->tjmRealise();
    }

    public function operandes(MoisChiffres $mois): array
    {
        return [new Operande('CA produit', $mois->caProduit(), 'eur'), new Operande('Jours valorisés', $mois->joursValorises(), 'j')];
    }

    public function note(ContexteNote $contexte): string
    {
        return 'CA produit ÷ jours valorisés' . $contexte->precedent;
    }
}
