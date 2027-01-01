<?php

declare(strict_types=1);

// Story: US-055, US-056

namespace App\Projet\Application\ControlerAlertes;

use App\Projet\Domain\ControleAlertes;

/** Ce que l'accueil et l'API disent du contrôle : le dernier (tout résultat), et si la surveillance de 24 h est dépassée ; `heuresDeRetard` est nul sans contrôle réussi (jamais une durée inventée). */
final readonly class EtatControleAlertes
{
    public function __construct(public ?ControleAlertes $dernier, public bool $enRetard, public ?int $heuresDeRetard) {}
}
