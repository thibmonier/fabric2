<?php

declare(strict_types=1);

// Story: US-043

namespace App\Shared\Domain;

/** Port : vérifie en lecture seule qu'un connecteur externe répond, sans rien écrire ni afficher de secret. */
interface SondeConnecteur
{
    public function nom(): string;

    public function sonder(): ResultatSonde;
}
