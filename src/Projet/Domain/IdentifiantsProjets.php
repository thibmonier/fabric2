<?php

declare(strict_types=1);

// Story: US-056

namespace App\Projet\Domain;

/** Port : tous les projets (terminés compris), sans périmètre, pour le contrôle périodique. */
interface IdentifiantsProjets
{
    /** @return list<string> */
    public function tous(): array;
}
