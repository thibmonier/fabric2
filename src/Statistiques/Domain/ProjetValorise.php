<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Domain;

/** Un projet avec montant et budget, ses jours facturables du mois et leur coût au tarif du profil (nul si un tarif manque). */
final readonly class ProjetValorise
{
    public function __construct(public Quantite $montant, public Quantite $budgetJours, public Quantite $jours, public ?Quantite $cout) {}
}
