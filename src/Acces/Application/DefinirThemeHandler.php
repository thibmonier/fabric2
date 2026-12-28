<?php

declare(strict_types=1);

// Story: US-021

namespace App\Acces\Application;

use App\Acces\Domain\PreferenceRepository;
use App\Acces\Domain\Theme;
use App\Acces\Domain\ThemeInconnu;

final readonly class DefinirThemeHandler
{
    public function __construct(private PreferenceRepository $preferences) {}

    /** @throws ThemeInconnu */
    public function __invoke(DefinirTheme $commande): Theme
    {
        $theme = Theme::depuis($commande->theme);
        $this->preferences->definirTheme($commande->utilisateurCode, $theme);

        return $theme;
    }
}
