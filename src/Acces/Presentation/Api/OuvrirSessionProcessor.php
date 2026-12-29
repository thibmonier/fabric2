<?php

declare(strict_types=1);

// Story: US-001, US-021, US-022

namespace App\Acces\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Acces\Application\ThemeCourantHandler;
use App\Acces\Application\ThemeGraphiquesCourantHandler;
use App\Acces\Application\UtilisateurCourant;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * La session est ouverte plus tôt par ProfilSimuleAuthenticator (même handler que l'écran) ;
 * ici on répond avec la personne connectée.
 *
 * @implements ProcessorInterface<ProfilChoisi, Moi>
 */
final readonly class OuvrirSessionProcessor implements ProcessorInterface
{
    public function __construct(
        private UtilisateurCourant $utilisateurCourant,
        private ThemeCourantHandler $themeCourant,
        private ThemeGraphiquesCourantHandler $themeGraphiques,
        #[Autowire('%app.profil_simule_actif%')]
        private bool $actif,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Moi
    {
        if (!$this->actif) {
            throw new NotFoundHttpException();
        }

        $utilisateur = $this->utilisateurCourant->obtenir() ?? throw new AccessDeniedException();

        return Moi::depuis($utilisateur, ($this->themeCourant)(), ($this->themeGraphiques)());
    }
}
