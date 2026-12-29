<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Domain;

/** Les chiffres que le point reprend des données importées, en jours (texte à deux décimales). Absent : jamais un zéro inventé. */
final readonly class ChiffresImportes
{
    public function __construct(
        public string $consomme,
        public ?string $resteAFaire,
        public ?string $atterrissage,
        public ?string $budgetRevise,
    ) {}
}
