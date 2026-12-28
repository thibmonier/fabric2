<?php

declare(strict_types=1);

// Story: US-021

namespace App\Acces\Presentation\Web;

use App\Acces\Application\ThemeCourantHandler;
use App\Acces\Domain\Theme;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** Expose au gabarit de base le thème de la personne connectée, pour le poser sur <html> dès le rendu serveur. */
final class ThemeExtension extends AbstractExtension
{
    public function __construct(private readonly ThemeCourantHandler $themeCourant) {}

    public function getFunctions(): array
    {
        return [new TwigFunction('theme_courant', $this->themeCourant(...))];
    }

    /** Valeur de l'attribut data-theme attendue par assets/styles/theme.css (« light » ou « dark »). */
    public function themeCourant(): string
    {
        return match (($this->themeCourant)()) {
            Theme::Clair => 'light',
            Theme::Sombre => 'dark',
        };
    }
}
