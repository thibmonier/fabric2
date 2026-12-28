<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Domain;

/** Port : les objets internes (clients, collaborateurs, projets, lots), quelle que soit leur source. */
interface ReferentielInterne
{
    public function existe(TypeObjet $type, string $id): bool;

    /** @return list<ObjetInterne> les premiers par libellé */
    public function proposer(TypeObjet $type, int $limite): array;
}
