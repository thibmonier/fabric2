<?php

declare(strict_types=1);

// Story: US-011, US-012, US-013, US-060

namespace App\Projet\Application\PointHebdoNouveau;

use App\Projet\Domain\ChiffresImportes;
use App\Projet\Domain\Cotations;
use App\Projet\Domain\Jalon;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\RisqueSuivi;
use App\Projet\Domain\Statut;

/**
 * Le point à ouvrir : la semaine, les chiffres importés du jour, le point de la semaine précédente (absent au premier point),
 * le point déjà enregistré cette semaine (à proposer à la place d'un doublon), les valeurs reprises dans le formulaire (note, cotations
 * et statut de la semaine précédente) le seuil critique (franchi, le statut affiché sera rouge quoi qu'il soit saisi), le prochain jalon (absent : la confiance est désactivée) la confiance reprise et les actions de risque échues (bandeau en tête du point, vide sans risque échu).
 */
final readonly class PointHebdoPreRempli
{
    /** @param list<RisqueSuivi> $risquesEchus risques ouverts dont l'action est échue, les plus anciens d'abord */
    public function __construct(
        public string $projetId,
        public \DateTimeImmutable $semaine,
        public ChiffresImportes $chiffres,
        public ?PointHebdo $precedent,
        public ?PointHebdo $existant,
        public ?string $synthese,
        public ?Cotations $cotations,
        public ?Statut $statutGlobal,
        public bool $seuilCritique,
        public ?Jalon $jalon,
        public ?int $confiance,
        public array $risquesEchus = [],
    ) {}
}
