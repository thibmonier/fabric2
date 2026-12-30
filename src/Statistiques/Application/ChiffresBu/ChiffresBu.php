<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Application\ChiffresBu;

/** Les chiffres de la BU d'un mois (AAAA-MM), évalués jusqu'à `fin` inclus : jours ouvrés écoulés sur ceux du mois, personnes facturables. */
final readonly class ChiffresBu
{
    /** @param list<ChiffreBu> $chiffres */
    public function __construct(
        public string $mois,
        public \DateTimeImmutable $fin,
        public int $joursOuvresEcoules,
        public int $joursOuvresDuMois,
        public int $effectif,
        public array $chiffres,
    ) {}
}
