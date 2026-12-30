<?php

declare(strict_types=1);

// Story: US-001, US-015, US-018, US-019, US-035, US-039

namespace App\Acces\Presentation\Web;

use App\Acces\Application\UtilisateurCourant;
use App\Acces\Domain\Role;
use App\Projet\Application\Accueil\SyntheseProjetsHandler;
use App\Projet\Application\Alertes\AlertesPrioritairesHandler;
use App\Projet\Application\Arbitrage\ArbitragesOuvertsHandler;
use App\Projet\Application\DecisionsAPrendre\DecisionsAPrendreHandler;
use App\Projet\Application\FacturationEnRetard\FacturationEnRetardHandler;
use App\Statistiques\Application\ActiviteQuatreSemaines\ConsulterActiviteHandler;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Twig\Environment;

#[AsController]
final readonly class AccueilController
{
    public function __construct(private Environment $twig, private UtilisateurCourant $utilisateurCourant, private SyntheseProjetsHandler $synthese, private ArbitragesOuvertsHandler $arbitrages, private FacturationEnRetardHandler $facturationEnRetard, private ConsulterActiviteHandler $activite, private AlertesPrioritairesHandler $alertes, private DecisionsAPrendreHandler $decisions, private AuthorizationCheckerInterface $autorisations) {}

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
        $synthese = Role::Administrateur === $utilisateur->role ? null : ($this->synthese)();
        $contexte = null === $synthese ? [] : ['synthese' => $synthese, 'coutsVisibles' => Role::Directeur === $utilisateur->role];
        // Les alertes prioritaires ne figurent que sur l'accueil du chef de projet (celui du directeur est livré à part).
        if (Role::ChefDeProjet === $utilisateur->role) {
            $contexte['alertes'] = ($this->alertes)();
        }
        // Demandes d'arbitrage et facturation en retard ne s'adressent qu'au directeur : seul son accueil les charge.
        if (null !== $synthese && Role::Directeur === $utilisateur->role) {
            $arbitrages = ($this->arbitrages)();
            $contexte['arbitrages'] = $arbitrages;
            // Décisions à prendre (US-018) : droit DECISIONS_VOIR, le même que pour l'API ; composées des projets et des demandes déjà lus.
            $this->autorisations->isGranted('DECISIONS_VOIR') || throw new AccessDeniedException();
            $contexte['decisionsAPrendre'] = ($this->decisions)($synthese, $arbitrages);
            $contexte['facturationEnRetard'] = ($this->facturationEnRetard)();
            // Activité de l'entité (US-019) : droit ACTIVITE_VOIR, donc le directeur seul, comme l'API.
            $contexte['activite'] = ($this->activite)();
        }

        return new Response($this->twig->render($gabarit, $contexte));
    }
}
