<?php

declare(strict_types=1);

// Story: US-001, US-015, US-018, US-019, US-035, US-039, US-017

namespace App\Acces\Presentation\Web;

use App\Acces\Application\UtilisateurCourant;
use App\Acces\Domain\Role;
use App\Projet\Presentation\Accueil\ComposerAccueil;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Twig\Environment;

#[AsController]
final readonly class AccueilController
{
    public function __construct(private Environment $twig, private UtilisateurCourant $utilisateurCourant, private ComposerAccueil $accueil) {}

    #[Route('/', name: 'racine', methods: ['GET'])]
    public function racine(): RedirectResponse
    {
        return new RedirectResponse('/accueil');
    }

    #[Route('/accueil', name: 'accueil', methods: ['GET'])]
    public function accueil(): Response
    {
        $utilisateur = $this->utilisateurCourant->obtenir() ?? throw new AccessDeniedException();

        // L'administrateur n'a pas accès aux projets : son accueil ne compose rien. Les autres profils lisent le même accueil composé que l'API.
        if (Role::Administrateur === $utilisateur->role) {
            return new Response($this->twig->render('accueil/administrateur.html.twig'));
        }
        $accueil = ($this->accueil)();

        return new Response($this->twig->render(Role::Directeur === $utilisateur->role ? 'accueil/directeur.html.twig' : 'accueil/chef_de_projet.html.twig', [
            'synthese' => $accueil->synthese,
            'coutsVisibles' => $accueil->coutsVisibles,
            'alertes' => $accueil->alertes,
            'aFaire' => $accueil->aFaire,
            'arbitrages' => $accueil->arbitrages,
            'decisionsAPrendre' => $accueil->decisions,
            'facturationEnRetard' => $accueil->facturationEnRetard,
            'activite' => $accueil->activite,
            'facture' => $accueil->facture,
            'tempsSaisis' => $accueil->tempsSaisis,
            'margePerdue' => $accueil->margePerdue,
        ]));
    }
}
