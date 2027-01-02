<?php

declare(strict_types=1);

// Story: US-017, US-054

namespace App\Projet\Domain;

/** Filtres de la liste des alertes : gravité, ancienneté minimale en jours, projet ; `avecReportees` inclut les alertes dont le report court encore (le directeur voit tout). */
final readonly class FiltreAlertes
{
    public function __construct(public ?NiveauAlerte $niveau = null, public ?int $ancienneteMinJours = null, public ?string $projetId = null, public bool $avecReportees = false) {}
}
