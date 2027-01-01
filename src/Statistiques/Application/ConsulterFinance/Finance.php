<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Application\ConsulterFinance;

use App\Statistiques\Domain\FacturesAEmettre;
use App\Statistiques\Domain\FiltresFinance;
use App\Statistiques\Domain\MoisFinance;
use App\Statistiques\Domain\NiveauCible;
use App\Statistiques\Domain\PoidsClients;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\RetardFacturation;

/**
 * L'écran Finance du directeur : cinq tuiles, le CA produit et l'échéancier de chaque mois, le tableau par projet, les factures à émettre et le poids des clients. Une valeur absente est nulle, jamais zéro.
 * Quand les coûts sont masqués (`masque` donne le motif), la marge à terminaison, la marge vendue et la marge perdue sont nulles partout : tuiles, lignes et total.
 * Il en va de même du CA produit et de ce qui le redonne : tuile, cible, CA de chaque mois, produit par projet, reste à facturer et avance (décision du PO du 01/01/2027).
 */
final readonly class Finance
{
    /**
     * @param list<MoisFinance>  $mois
     * @param list<LigneFinance> $lignes
     */
    public function __construct(
        public FiltresFinance $filtres,
        public ?string $masque,
        public array $mois,
        public ?Quantite $cibleMin,
        public ?Quantite $cibleMax,
        public ?Quantite $caProduit,
        public ?NiveauCible $niveauCa,
        public ?Quantite $margeATerminaison,
        public ?Quantite $margeVendue,
        public ?Quantite $carnet,
        public ?Quantite $joursSignes,
        public ?Quantite $resteAFacturer,
        public ?Quantite $avance,
        public RetardFacturation $retard,
        public array $lignes,
        public ?Quantite $margePerdueTotale,
        public ColonneFinance $tri,
        public bool $descendant,
        public FacturesAEmettre $aEmettre,
        public PoidsClients $poids,
    ) {}
}
