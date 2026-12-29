<?php

declare(strict_types=1);

// Story: US-021, US-022

namespace App\Acces\Domain;

interface PreferenceRepository
{
    /** Clair tant que la personne n'a rien choisi. */
    public function themeDe(string $utilisateurCode): Theme;

    public function definirTheme(string $utilisateurCode, Theme $theme): void;

    /** Clair tant que la personne n'a pas choisi les graphiques sombres. */
    public function themeGraphiquesDe(string $utilisateurCode): Theme;

    public function definirThemeGraphiques(string $utilisateurCode, Theme $theme): void;
}
