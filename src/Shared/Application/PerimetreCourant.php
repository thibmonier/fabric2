<?php

declare(strict_types=1);

// Story: US-003

namespace App\Shared\Application;

use App\Shared\Domain\PerimetreProjets;

/** Port : projets visibles par la personne connectée (périmètre vide si personne n'est connecté). */
interface PerimetreCourant
{
    public function obtenir(): PerimetreProjets;
}
