<?php

declare(strict_types=1);

// Story: US-021, US-022

namespace App\Acces\Infrastructure\Doctrine;

use App\Acces\Domain\PreferenceRepository;
use App\Acces\Domain\PreferenceUtilisateur;
use App\Acces\Domain\Theme;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(PreferenceRepository::class)]
final readonly class DoctrinePreferenceRepository implements PreferenceRepository
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    public function themeDe(string $utilisateurCode): Theme
    {
        return $this->entityManager->find(PreferenceUtilisateur::class, $utilisateurCode)?->theme() ?? Theme::parDefaut();
    }

    public function definirTheme(string $utilisateurCode, Theme $theme): void
    {
        $this->modifier($utilisateurCode, static fn(PreferenceUtilisateur $preference) => $preference->changerTheme($theme), new PreferenceUtilisateur($utilisateurCode, $theme));
    }

    public function themeGraphiquesDe(string $utilisateurCode): Theme
    {
        return $this->entityManager->find(PreferenceUtilisateur::class, $utilisateurCode)?->themeGraphiques() ?? Theme::parDefaut();
    }

    public function definirThemeGraphiques(string $utilisateurCode, Theme $theme): void
    {
        $this->modifier($utilisateurCode, static fn(PreferenceUtilisateur $preference) => $preference->changerThemeGraphiques($theme), new PreferenceUtilisateur($utilisateurCode, Theme::parDefaut(), $theme));
    }

    /** Modifie la préférence existante, ou enregistre `$nouvelle` si la personne n'a encore rien choisi. */
    private function modifier(string $utilisateurCode, \Closure $changer, PreferenceUtilisateur $nouvelle): void
    {
        $preference = $this->entityManager->find(PreferenceUtilisateur::class, $utilisateurCode);
        if (null === $preference) {
            $this->entityManager->persist($nouvelle);
        } else {
            $changer($preference);
        }
        $this->entityManager->flush();
    }
}
