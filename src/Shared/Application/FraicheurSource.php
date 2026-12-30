<?php

declare(strict_types=1);

// Story: US-023

namespace App\Shared\Application;

/** Fraîcheur d'une source : date du dernier import appliqué (jamais un import rejeté), `null` si aucun n'a abouti. */
final readonly class FraicheurSource
{
    public function __construct(
        public string $code,
        public string $libelle,
        public ?\DateTimeImmutable $derniereLe,
        public bool $ancienne,
    ) {}

    public function aucunImport(): bool
    {
        return !$this->derniereLe instanceof \DateTimeImmutable;
    }
}
