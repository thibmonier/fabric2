<?php

declare(strict_types=1);

// Story: US-050

namespace App\Shared\Application;

/** Port : tous les collaborateurs du référentiel, pas seulement ceux d'un projet (un nom cité à tort reste pseudonymisé). */
interface NomsCollaborateurs
{
    /** @return array<string, string> nom affiché => code */
    public function noms(): array;
}
