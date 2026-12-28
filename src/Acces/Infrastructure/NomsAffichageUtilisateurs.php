<?php

declare(strict_types=1);

// Story: US-031, US-032

namespace App\Acces\Infrastructure;

use App\Acces\Domain\UtilisateurRepository;
use App\Shared\Application\NomsAffichage;

/** Les noms viennent des profils du module Acces : les autres modules ne les lisent que par le port `NomsAffichage`. */
final readonly class NomsAffichageUtilisateurs implements NomsAffichage
{
    public function __construct(private UtilisateurRepository $utilisateurs) {}

    public function nom(string $code): string
    {
        return $this->utilisateurs->parCode($code)->nom ?? $code;
    }
}
