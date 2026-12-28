<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Acces\Domain\PreferenceRepository;
use App\Acces\Domain\Theme;

final class PreferencesEnMemoire implements PreferenceRepository
{
    /** @var array<string, Theme> */
    private array $themes = [];

    public function themeDe(string $utilisateurCode): Theme
    {
        return $this->themes[$utilisateurCode] ?? Theme::parDefaut();
    }

    public function definirTheme(string $utilisateurCode, Theme $theme): void
    {
        $this->themes[$utilisateurCode] = $theme;
    }
}
