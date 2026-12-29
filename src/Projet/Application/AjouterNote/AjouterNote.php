<?php

declare(strict_types=1);

// Story: US-014

namespace App\Projet\Application\AjouterNote;

final readonly class AjouterNote
{
    public function __construct(
        public string $projetId,
        public string $type,
        public string $contenu,
        public string $auteur,
        public ?string $responsable = null,
        public ?string $echeance = null,
    ) {}
}
