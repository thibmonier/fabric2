<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Application;

/**
 * Indicateurs de la fiche projet, en jours (texte à deux décimales, point décimal) et en euros pour le vendu.
 * Les euros du consommé, de l'atterrissage et les marges viennent avec US-008 (coût par profil, masquage).
 */
final readonly class IndicateursProjet
{
    public function __construct(
        public string $projetId,
        public \DateTimeImmutable $au,
        public string $venduJours,
        public ?string $venduEuros,
        public string $consommeJours,
        public ?string $resteAFaireJours,
        public IndicateurCalcule $atterrissage,
        public IndicateurCalcule $derive,
        public ?string $derivePourcentage,
        public IndicateurCalcule $avancement,
    ) {}
}
