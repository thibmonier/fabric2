<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Domain;

/** Filtres de la liste des alertes : gravité, ancienneté minimale en jours, projet. */
final readonly class FiltreAlertes
{
    public function __construct(public ?NiveauAlerte $niveau = null, public ?int $ancienneteMinJours = null, public ?string $projetId = null) {}
}
