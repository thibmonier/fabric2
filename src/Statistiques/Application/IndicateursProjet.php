<?php

declare(strict_types=1);

// Story: US-006, US-008

namespace App\Statistiques\Application;

/**
 * Indicateurs de la fiche projet, en jours (texte à deux décimales, point décimal) et en euros pour le vendu.
 * Marges (US-008) : les coûts sont masqués avant d'arriver ici pour qui ne doit pas les voir (jamais seulement dans un gabarit).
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
        public IndicateurCalcule $margeVendue,
        public IndicateurCalcule $margeATerminaison,
        public EcartMargeIndicateur $ecartMarge,
    ) {}
}
