<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Domain\Ia;

/** Port : la fonction est-elle activée (IA_ACTIVE) ? Relu à chaque appel, pour qu'on puisse la couper sans redémarrer. */
interface ConfigurationIa
{
    public function active(): bool;
}
