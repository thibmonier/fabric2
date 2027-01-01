<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

/** Un mois de l'écran Finance : projets valorisés (CA produit), facturé et reste à facturer de l'échéancier ; absent (null) quand rien n'est connu, jamais zéro. */
final readonly class MoisFinance
{
    /** @param list<ProjetValorise> $projets */
    public function __construct(public Periode $periode, public array $projets, public ?Quantite $facture, public ?Quantite $aFacturer) {}

    public function caProduit(): ?Quantite
    {
        return CaProduit::total(array_map(static fn(ProjetValorise $p): ?Quantite => CaProduit::deProjet($p->montant, $p->budgetJours, $p->jours), $this->projets));
    }
}
