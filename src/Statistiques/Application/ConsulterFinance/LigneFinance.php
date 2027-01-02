<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Application\ConsulterFinance;

use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SanteProjet;
use App\Statistiques\Domain\StatutMargeFinance;

/**
 * Une ligne du tableau « Marge et facturation par projet ». Marges, écart, marge perdue et statut sont nuls quand les coûts sont masqués (US-008) ou non calculables :
 * le tableau n'en laisse aucune trace. `produit`, `resteAFacturer` et `avance` (ils redonnent le CA produit) sont nuls eux aussi quand les coûts sont masqués ; `produit` est nul sans budget en jours (projet non valorisable).
 */
final readonly class LigneFinance
{
    public function __construct(
        public string $id,
        public string $nom,
        public string $client,
        public Quantite $montant,
        public ?Quantite $produit,
        public ?Quantite $facture,
        public ?Quantite $resteAFacturer,
        public ?Quantite $avance,
        public ?Quantite $margeVendue,
        public ?Quantite $margeATerminaison,
        public ?Quantite $ecartPoints,
        public ?Quantite $margePerdue,
        public ?Quantite $ecartEuros,
        public ?StatutMargeFinance $statut,
        public ?SanteProjet $sante = null,
    ) {}
}
