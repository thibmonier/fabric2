<?php

declare(strict_types=1);

// Story: US-042

namespace App\Shared\Application;

/** Port : le projet que l'entrée « Point hebdomadaire » du menu doit ouvrir pour la personne connectée (null : aucun projet dans son périmètre). */
interface PointHebdoAOuvrir
{
    public function projetId(): ?string;
}
