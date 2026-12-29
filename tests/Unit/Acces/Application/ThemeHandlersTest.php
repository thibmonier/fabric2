<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Application;

use App\Acces\Application\DefinirTheme;
use App\Acces\Application\DefinirThemeGraphiques;
use App\Acces\Application\DefinirThemeGraphiquesHandler;
use App\Acces\Application\DefinirThemeHandler;
use App\Acces\Application\ThemeCourantHandler;
use App\Acces\Application\ThemeGraphiquesCourantHandler;
use App\Acces\Application\UtilisateurCourant;
use App\Acces\Domain\Role;
use App\Acces\Domain\Theme;
use App\Acces\Domain\ThemeInconnu;
use App\Acces\Domain\Utilisateur;
use App\Tests\Support\PreferencesEnMemoire;
use PHPUnit\Framework\TestCase;

final class ThemeHandlersTest extends TestCase
{
    private PreferencesEnMemoire $preferences;

    protected function setUp(): void
    {
        $this->preferences = new PreferencesEnMemoire();
    }

    public function testDefinirLeThemeSombreLeConserve(): void
    {
        $theme = (new DefinirThemeHandler($this->preferences))(new DefinirTheme('camille-cp', 'sombre'));

        self::assertSame(Theme::Sombre, $theme);
        self::assertSame(Theme::Sombre, $this->preferences->themeDe('camille-cp'));
    }

    public function testUnThemeInconnuEstRefuseSansRienEcrire(): void
    {
        try {
            (new DefinirThemeHandler($this->preferences))(new DefinirTheme('camille-cp', 'violet'));
            self::fail('Un thème inconnu doit être refusé.');
        } catch (ThemeInconnu) {
            self::assertSame(Theme::Clair, $this->preferences->themeDe('camille-cp'));
        }
    }

    public function testLeThemeCourantEstCeluiDeLaPersonneConnectee(): void
    {
        $this->preferences->definirTheme('camille-cp', Theme::Sombre);

        $theme = (new ThemeCourantHandler($this->connecte(new Utilisateur('camille-cp', 'Camille', Role::ChefDeProjet)), $this->preferences))();

        self::assertSame(Theme::Sombre, $theme);
    }

    public function testSansPersonneConnecteeLeThemeEstClair(): void
    {
        self::assertSame(Theme::Clair, (new ThemeCourantHandler($this->connecte(null), $this->preferences))());
    }

    public function testDefinirLesGraphiquesSombresLesConserveSansToucherAuTheme(): void
    {
        $theme = (new DefinirThemeGraphiquesHandler($this->preferences))(new DefinirThemeGraphiques('camille-cp', 'sombre'));

        self::assertSame(Theme::Sombre, $theme);
        self::assertSame(Theme::Sombre, $this->preferences->themeGraphiquesDe('camille-cp'));
        self::assertSame(Theme::Clair, $this->preferences->themeDe('camille-cp'));
    }

    public function testUnThemeDeGraphiquesInconnuEstRefuseSansRienEcrire(): void
    {
        try {
            (new DefinirThemeGraphiquesHandler($this->preferences))(new DefinirThemeGraphiques('camille-cp', 'violet'));
            self::fail('Un thème inconnu doit être refusé.');
        } catch (ThemeInconnu) {
            self::assertSame(Theme::Clair, $this->preferences->themeGraphiquesDe('camille-cp'));
        }
    }

    public function testLeThemeDesGraphiquesCourantEstCeluiDeLaPersonneConnecteeEtClairSinon(): void
    {
        $this->preferences->definirThemeGraphiques('camille-cp', Theme::Sombre);

        $connectee = new ThemeGraphiquesCourantHandler($this->connecte(new Utilisateur('camille-cp', 'Camille', Role::ChefDeProjet)), $this->preferences);
        $anonyme = new ThemeGraphiquesCourantHandler($this->connecte(null), $this->preferences);

        self::assertSame(Theme::Sombre, $connectee());
        self::assertSame(Theme::Clair, $anonyme());
    }

    private function connecte(?Utilisateur $utilisateur): UtilisateurCourant
    {
        return new readonly class ($utilisateur) implements UtilisateurCourant {
            public function __construct(private ?Utilisateur $utilisateur) {}

            public function obtenir(): ?Utilisateur
            {
                return $this->utilisateur;
            }
        };
    }
}
