<?php

declare(strict_types=1);

// Story: US-021

namespace App\Acces\Infrastructure\Doctrine;

use App\Acces\Domain\PreferenceRepository;
use App\Acces\Domain\PreferenceUtilisateur;
use App\Acces\Domain\Theme;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrinePreferenceRepository implements PreferenceRepository
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    public function themeDe(string $utilisateurCode): Theme
    {
        return $this->entityManager->find(PreferenceUtilisateur::class, $utilisateurCode)?->theme() ?? Theme::parDefaut();
    }

    public function definirTheme(string $utilisateurCode, Theme $theme): void
    {
        $preference = $this->entityManager->find(PreferenceUtilisateur::class, $utilisateurCode);
        if (null === $preference) {
            $this->entityManager->persist(new PreferenceUtilisateur($utilisateurCode, $theme));
        } else {
            $preference->changerTheme($theme);
        }
        $this->entityManager->flush();
    }
}
