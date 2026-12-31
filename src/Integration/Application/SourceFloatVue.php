<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Application;

/** Carte « Float » de l'écran Imports : le dernier import (quel que soit son statut), le dernier appliqué et le prochain planifié. */
final readonly class SourceFloatVue
{
    public function __construct(
        public ?SuiviImport $dernier,
        public ?SuiviImport $dernierApplique,
        public \DateTimeImmutable $prochain,
    ) {}

    /** Un import Float attend son traitement : relancer ferait un 409 (ImportEnCours). */
    public function enCours(): bool
    {
        return \in_array($this->dernier?->statut, ['recu', 'valide'], true);
    }

    public function rejete(): bool
    {
        return 'rejete' === $this->dernier?->statut;
    }
}
