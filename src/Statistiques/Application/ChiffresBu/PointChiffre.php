<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Application\ChiffresBu;

use App\Statistiques\Domain\Quantite;

/** Valeur d'un chiffre pour un mois (AAAA-MM) de la tendance ; nulle quand le mois n'a pas de donnée ou que le chiffre est masqué. */
final readonly class PointChiffre
{
    public function __construct(public string $mois, public ?Quantite $valeur) {}
}
