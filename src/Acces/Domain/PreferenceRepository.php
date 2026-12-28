<?php

declare(strict_types=1);

// Story: US-021

namespace App\Acces\Domain;

interface PreferenceRepository
{
    /** Clair tant que la personne n'a rien choisi. */
    public function themeDe(string $utilisateurCode): Theme;

    public function definirTheme(string $utilisateurCode, Theme $theme): void;
}
