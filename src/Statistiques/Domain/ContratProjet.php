<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Domain;

/** Ce qui a été vendu : jours des lots, montant du contrat (euros, nul si non renseigné) et budget révisé (nul tant qu'il n'est pas révisé). */
final readonly class ContratProjet
{
    public function __construct(public Quantite $venduJours, public ?string $montantContrat, public ?Quantite $budgetRevise) {}
}
