<?php

declare(strict_types=1);

// Story: US-011, US-012

namespace App\Projet\Application\PointHebdoNouveau;

use App\Projet\Domain\ChiffresImportes;
use App\Projet\Domain\Cotations;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\Statut;

/**
 * Le point à ouvrir : la semaine, les chiffres importés du jour, le point de la semaine précédente (absent au premier point),
 * le point déjà enregistré cette semaine (à proposer à la place d'un doublon), les valeurs reprises dans le formulaire (note, cotations
 * et statut de la semaine précédente) et le seuil critique : franchi, le statut affiché sera rouge quoi qu'il soit saisi.
 */
final readonly class PointHebdoPreRempli
{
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
    ) {}
}
