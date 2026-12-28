<?php

declare(strict_types=1);

// Story: US-008

namespace App\Acces\Domain;

/** Décision de masquage d'un coût : `raison` dit pourquoi, en toutes lettres, et vaut null quand la valeur est visible. */
final readonly class Masquage
{
    private function __construct(public ?string $raison) {}

    public static function visible(): self
    {
        return new self(null);
    }

    public static function pour(string $raison): self
    {
        return new self($raison);
    }

    public function estMasque(): bool
    {
        return null !== $this->raison;
    }
}
