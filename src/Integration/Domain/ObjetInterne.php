<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Domain;

/** Un objet déjà connu de l'application, proposé comme cible d'une correspondance. */
final readonly class ObjetInterne
{
    public function __construct(public string $id, public string $libelle) {}
}
