<?php

declare(strict_types=1);

// Story: US-006, US-008

namespace App\Statistiques\Domain;

/** Ce qui a été vendu : jours des lots, montant du contrat (euros, nul si non renseigné), budget révisé (nul tant qu'il n'est pas révisé), coût prévu et achats (euros, nuls si non renseignés). */
final readonly class ContratProjet
{
    public function __construct(
        public Quantite $venduJours,
        public ?string $montantContrat,
        public ?Quantite $budgetRevise,
        public ?Quantite $coutPrevu = null,
        public ?Quantite $achats = null,
    ) {}
}
