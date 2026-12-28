<?php

declare(strict_types=1);

// Story: US-003

namespace App\Acces\Infrastructure\Security;

use App\Acces\Application\UtilisateurCourant;
use App\Shared\Application\PerimetreCourant;
use App\Shared\Domain\PerimetreProjets;

final readonly class SecurityPerimetreCourant implements PerimetreCourant
{
    public function __construct(private UtilisateurCourant $utilisateurCourant) {}

    public function obtenir(): PerimetreProjets
    {
        return $this->utilisateurCourant->obtenir()?->perimetreProjets() ?? PerimetreProjets::aucun();
    }
}
