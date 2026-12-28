<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

/** Ce qui rend une ligne inutilisable ; devient une anomalie de l'import sans bloquer les autres lignes. */
final readonly class ProblemeLigne
{
    public function __construct(
        public int $ligne,
        public TypeAnomalie $type,
        public string $message,
        public ?ReferenceInconnue $reference = null,
    ) {}
}
