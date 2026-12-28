<?php

declare(strict_types=1);

// Story: US-002, US-008

namespace App\Staffing\Domain;

/** `code` est un pseudonyme stable ; aucun coût individuel n'existe ici (NFR-012) : `profilCode` rattache la personne au tarif de son profil (US-008). */
final readonly class Collaborateur
{
    public function __construct(
        public string $id,
        public string $code,
        public string $nomAffiche,
        public bool $facturable,
        public string $capaciteHebdoJours,
        public string $sourceId,
        public string $cleSource,
        public ?string $profilCode = null,
    ) {}
}
