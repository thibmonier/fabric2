<?php

declare(strict_types=1);

// Story: US-002

namespace App\Projet\Domain;

/** Client importé. `sourceId` désigne la source d'origine (module Integration) : référence par identifiant, pas par objet. */
final readonly class Client
{
    public function __construct(
        public string $id,
        public string $nom,
        public string $sourceId,
        public string $cleSource,
    ) {}
}
