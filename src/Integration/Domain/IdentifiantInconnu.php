<?php

declare(strict_types=1);

// Story: US-038

namespace App\Integration\Domain;

/** Une clé citée par une source sans objet ni correspondance, avec le nombre de lignes d'import qu'elle bloque. */
final readonly class IdentifiantInconnu
{
    public function __construct(
        public string $codeSource,
        public string $libelleSource,
        public TypeObjet $type,
        public string $cle,
        public int $lignes,
    ) {}
}
