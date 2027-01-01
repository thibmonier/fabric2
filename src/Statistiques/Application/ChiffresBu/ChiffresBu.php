<?php

declare(strict_types=1);

// Story: US-020, US-051

namespace App\Statistiques\Application\ChiffresBu;

/**
 * Les chiffres de la BU d'un mois (AAAA-MM), évalués jusqu'à `fin` inclus : jours ouvrés écoulés sur ceux du mois, personnes facturables.
 * `repli` nomme le mois courant (AAAA-MM) quand, sans temps saisi dedans, les chiffres présentés sont ceux du dernier mois qui en a.
 */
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
        public ?string $repli = null,
    ) {}
}
