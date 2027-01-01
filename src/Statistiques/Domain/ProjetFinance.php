<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

/**
 * Un projet sous contrat de l'écran Finance : ce qui sert aux formules (CA produit, carnet, marges). Le consommé, le reste à faire et leur coût sont cumulés à date ;
 * les jours facturables et le facturé ne portent que sur la période. `coutConsomme` est nul si un tarif manque, `resteAFaire` tant qu'aucun n'est saisi.
 */
final readonly class ProjetFinance
{
    public function __construct(
        public string $id,
        public string $nom,
        public string $client,
        public Quantite $montant,
        public Quantite $budgetJours,
        public ?Quantite $coutPrevu,
        public Quantite $achats,
        public Quantite $consomme,
        public ?Quantite $resteAFaire,
        public ?Quantite $coutConsomme,
        public Quantite $joursPeriode,
        public ?Quantite $facture,
    ) {}
}
