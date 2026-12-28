<?php

declare(strict_types=1);

// Story: US-031, US-032

namespace App\Shared\Application;

/** Port : nom d'affichage d'un code de compte (chef de projet, auteur d'une saisie) ; le code lui-même quand aucun nom n'est connu. */
interface NomsAffichage
{
    public function nom(string $code): string;
}
