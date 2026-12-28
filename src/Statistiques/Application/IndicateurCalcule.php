<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Application;

/** Un indicateur avec sa formule et ses termes, tels que l'écran et l'API les affichent (NFR-020) ; `valeur` nulle : non calculé. */
final readonly class IndicateurCalcule
{
    /** @param array<string, ?string> $termes jours (ou pourcentage) de chaque terme de la formule, nul si non saisi */
    public function __construct(public string $formule, public array $termes, public ?string $valeur) {}
}
