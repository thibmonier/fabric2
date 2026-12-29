<?php

declare(strict_types=1);

// Story: US-001, US-021, US-022

namespace App\Acces\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Acces\Application\ThemeCourantHandler;
use App\Acces\Application\ThemeGraphiquesCourantHandler;
use App\Acces\Application\UtilisateurCourant;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/** @implements ProviderInterface<Moi> */
final readonly class MoiProvider implements ProviderInterface
{
    public function __construct(private UtilisateurCourant $utilisateurCourant, private ThemeCourantHandler $themeCourant, private ThemeGraphiquesCourantHandler $themeGraphiques) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): Moi
    {
        $utilisateur = $this->utilisateurCourant->obtenir() ?? throw new AccessDeniedException();

        return Moi::depuis($utilisateur, ($this->themeCourant)(), ($this->themeGraphiques)());
    }
}
