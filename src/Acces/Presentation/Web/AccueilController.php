<?php

declare(strict_types=1);

// Story: US-001, US-015, US-035

namespace App\Acces\Presentation\Web;

use App\Acces\Application\UtilisateurCourant;
use App\Acces\Domain\Role;
use App\Projet\Application\Accueil\SyntheseProjetsHandler;
use App\Projet\Application\Alertes\AlertesPrioritairesHandler;
use App\Projet\Application\Arbitrage\ArbitragesOuvertsHandler;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Twig\Environment;

#[AsController]
final readonly class AccueilController
{
    public function __construct(private Environment $twig, private UtilisateurCourant $utilisateurCourant, private SyntheseProjetsHandler $synthese, private ArbitragesOuvertsHandler $arbitrages, private AlertesPrioritairesHandler $alertes) {}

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

        // Pas de synthèse pour l'administrateur : il n'a pas accès aux projets.
        $contexte = Role::Administrateur === $utilisateur->role ? [] : ['synthese' => ($this->synthese)(), 'coutsVisibles' => Role::Directeur === $utilisateur->role];
        // Les alertes prioritaires ne figurent que sur l'accueil du chef de projet (celui du directeur est livré à part).
        if (Role::ChefDeProjet === $utilisateur->role) {
            $contexte['alertes'] = ($this->alertes)();
        }
        // Les demandes d'arbitrage ne s'adressent qu'au directeur : seul son accueil les charge.
        if (Role::Directeur === $utilisateur->role) {
            $contexte['arbitrages'] = ($this->arbitrages)();
        }

        return new Response($this->twig->render($gabarit, $contexte));
    }
}
