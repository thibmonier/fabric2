<?php

declare(strict_types=1);

// Story: US-003

namespace App\Shared\Domain;

/**
 * Projets qu'une personne a le droit de voir : tous, ceux d'un chef de projet, ou aucun (refus par défaut).
 * Règle unique, lue par le voter (un projet) et par la requête de liste (filtre SQL) : écran et API ne peuvent pas diverger.
 */
final readonly class PerimetreProjets
{
    private function __construct(private bool $tous, private ?string $chefProjetCode) {}

    public static function tous(): self
    {
        return new self(true, null);
    }

    public static function deChefDeProjet(string $chefProjetCode): self
    {
        return new self(false, $chefProjetCode);
    }

    public static function aucun(): self
    {
        return new self(false, null);
    }

    public function autorise(string $chefProjetCode): bool
    {
        return $this->tous || $this->chefProjetCode === $chefProjetCode;
    }

    /** Tous les projets : le directeur. */
    public function estTous(): bool
    {
        return $this->tous;
    }

    public function estVide(): bool
    {
        return !$this->tous && null === $this->chefProjetCode;
    }

    /** Code du chef de projet auquel la liste est limitée ; null pour « tous » comme pour « aucun » (voir estVide). */
    public function chefProjetCode(): ?string
    {
        return $this->chefProjetCode;
    }
}
