<?php

declare(strict_types=1);

// Story: US-021

namespace App\Acces\Domain;

/** Préférences d'une personne, conservées en base pour qu'elles la suivent d'un poste à l'autre. */
class PreferenceUtilisateur
{
    public function __construct(
        private readonly string $utilisateurCode,
        private Theme $theme,
    ) {}

    public function utilisateurCode(): string
    {
        return $this->utilisateurCode;
    }

    public function theme(): Theme
    {
        return $this->theme;
    }

    public function changerTheme(Theme $theme): void
    {
        $this->theme = $theme;
    }
}
