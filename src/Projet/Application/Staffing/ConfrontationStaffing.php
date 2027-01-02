<?php

declare(strict_types=1);

// Story: US-061

namespace App\Projet\Application\Staffing;

use App\Projet\Domain\ConfrontationParProfil;
use App\Projet\Domain\EcartStaffing;
use App\Projet\Domain\FinResultante;

/**
 * Le staffing prévu confronté au reste à faire courant du projet, sur l'horizon lu (du lundi courant au lundi `finHorizon`). Mêmes données pour l'écran et l'API.
 * Reste à faire non saisi : `ecart` et `fin` sont absents, jamais un zéro. `parProfil` porte la même confrontation profil par profil (ADR-014, US-063).
 */
final readonly class ConfrontationStaffing
{
    public function __construct(
        public \DateTimeImmutable $debut,
        public \DateTimeImmutable $finHorizon,
        public ?EcartStaffing $ecart,
        public ?FinResultante $fin,
        public ?\DateTimeImmutable $finContractuelle,
        public ?int $ecartSemaines,
        public ConfrontationParProfil $parProfil,
    ) {}
}
