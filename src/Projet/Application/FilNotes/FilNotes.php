<?php

declare(strict_types=1);

// Story: US-014

namespace App\Projet\Application\FilNotes;

final readonly class FilNotes
{
    public function __construct(public string $projetId, public ?string $recherche = null, public ?string $type = null) {}
}
