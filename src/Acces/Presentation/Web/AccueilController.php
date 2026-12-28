<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Presentation\Web;

use App\Acces\Application\UtilisateurCourant;
use App\Acces\Domain\Role;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Twig\Environment;

#[AsController]
final readonly class AccueilController
{
    public function __construct(private Environment $twig, private UtilisateurCourant $utilisateurCourant) {}

    #[Route('/', name: 'racine', methods: ['GET'])]
    public function racine(): RedirectResponse
    {
        return new RedirectResponse('/accueil');
    }

    #[Route('/accueil', name: 'accueil', methods: ['GET'])]
    public function accueil(): Response
    {
        $utilisateur = $this->utilisateurCourant->obtenir() ?? throw new AccessDeniedException();

        $gabarit = match ($utilisateur->role) {
            Role::ChefDeProjet => 'accueil/chef_de_projet.html.twig',
            Role::Directeur => 'accueil/directeur.html.twig',
            Role::Administrateur => 'accueil/administrateur.html.twig',
        };

        return new Response($this->twig->render($gabarit));
    }
}
