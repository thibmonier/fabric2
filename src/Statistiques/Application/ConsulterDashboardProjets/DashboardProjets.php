<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Application\ConsulterDashboardProjets;

use App\Statistiques\Domain\AtterrissageTotal;
use App\Statistiques\Domain\FiltresProjets;
use App\Statistiques\Domain\HorsNuage;
use App\Statistiques\Domain\PointMargeDerive;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\RepartitionSante;
use App\Statistiques\Domain\SeuilsDerive;

/**
 * Le dashboard Projets du directeur : santé, atterrissage total face au vendu et dérive totale, marges agrégées, nuage marge / dérive et tableau des projets actifs.
 * Coûts masqués (`masque` donne le motif) : marges, nuage et marge finale sont nuls ou vides, et le tri par marge retombe sur la dérive. Une valeur absente est nulle, jamais zéro.
 */
final readonly class DashboardProjets
{
    /**
     * @param list<LigneProjets>    $lignes
     * @param list<PointMargeDerive> $nuage
     * @param list<HorsNuage>        $horsNuage projets que le nuage ne place pas, avec la raison ; vide quand les coûts sont masqués (aucune marge à deviner)
     */
    public function __construct(
        public FiltresProjets $filtres,
        public ?string $masque,
        public RepartitionSante $repartition,
        public AtterrissageTotal $atterrissage,
        public ?string $deriveTotale,
        public ?Quantite $margeATerminaison,
        public ?Quantite $margeVendue,
        public SeuilsDerive $seuils,
        public array $lignes,
        public array $nuage,
        public array $horsNuage,
        public ColonneProjets $tri,
        public bool $descendant,
    ) {}
}
