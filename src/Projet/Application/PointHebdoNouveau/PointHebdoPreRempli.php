<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Application\PointHebdoNouveau;

use App\Projet\Domain\ChiffresImportes;
use App\Projet\Domain\PointHebdo;

/**
 * Le point à ouvrir : la semaine, les chiffres importés du jour, le point de la semaine précédente (absent au premier point),
 * le point déjà enregistré cette semaine (à proposer à la place d'un doublon) et les valeurs reprises dans le formulaire.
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
    ) {}
}
