<?php

declare(strict_types=1);

// Story: US-021, US-022

namespace App\Acces\Domain;

/** Préférences d'une personne, conservées en base pour qu'elles la suivent d'un poste à l'autre. */
class PreferenceUtilisateur
{
    public function __construct(
        private readonly string $utilisateurCode,
        private Theme $theme,
        private Theme $themeGraphiques = Theme::Clair,
    ) {}

    public function utilisateurCode(): string
    {
        return $this->utilisateurCode;
    }

    public function theme(): Theme
    {
        return $this->theme;
    }

    /** Les graphiques restent clairs tant que la personne n'a pas choisi l'option « graphiques sombres » (DES-03). */
    public function themeGraphiques(): Theme
    {
        return $this->themeGraphiques;
    }

    public function changerThemeGraphiques(Theme $theme): void
    {
        $this->themeGraphiques = $theme;
    }

    public function changerTheme(Theme $theme): void
    {
        $this->theme = $theme;
    }
}
