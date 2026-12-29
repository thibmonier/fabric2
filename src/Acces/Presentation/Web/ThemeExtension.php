<?php

declare(strict_types=1);

// Story: US-021, US-022

namespace App\Acces\Presentation\Web;

use App\Acces\Application\ThemeCourantHandler;
use App\Acces\Application\ThemeGraphiquesCourantHandler;
use App\Acces\Domain\Theme;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** Expose au gabarit de base le thème de la personne connectée, pour le poser sur <html> dès le rendu serveur. */
final class ThemeExtension extends AbstractExtension
{
    public function __construct(private readonly ThemeCourantHandler $themeCourant, private readonly ThemeGraphiquesCourantHandler $themeGraphiques) {}

    public function getFunctions(): array
    {
        return [new TwigFunction('theme_courant', $this->themeCourant(...)), new TwigFunction('graphiques_sombres', $this->graphiquesSombres(...))];
    }

    /** Valeur de l'attribut data-theme attendue par assets/styles/theme.css (« light » ou « dark »). */
    public function themeCourant(): string
    {
        return match (($this->themeCourant)()) {
            Theme::Clair => 'light',
            Theme::Sombre => 'dark',
        };
    }

    /** Les graphiques ne sont sombres que si la personne l'a choisi ET que le thème est sombre : en thème clair, l'option est sans effet. */
    public function graphiquesSombres(): bool
    {
        return Theme::Sombre === ($this->themeCourant)() && Theme::Sombre === ($this->themeGraphiques)();
    }
}
