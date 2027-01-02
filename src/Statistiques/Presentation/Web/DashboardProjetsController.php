<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Presentation\Web;

use App\Statistiques\Application\ConsulterDashboardProjets\ColonneProjets;
use App\Statistiques\Application\ConsulterDashboardProjets\ConsulterDashboardProjets;
use App\Statistiques\Application\ConsulterDashboardProjets\ConsulterDashboardProjetsHandler;
use App\Statistiques\Domain\FiltreInconnu;
use App\Statistiques\Domain\FiltresProjets;
use App\Statistiques\Presentation\DroitProjetsBu;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/** Dashboard Projets du directeur : mêmes handler et droit (BuVoter) que l'API, aucune règle métier ici. Les filtres et le tri vivent dans l'adresse. */
#[AsController]
final readonly class DashboardProjetsController
{
    public function __construct(private Environment $twig, private DroitProjetsBu $droit, private ConsulterDashboardProjetsHandler $dashboard) {}

    #[Route('/dashboard/projets', name: 'dashboard_projets', methods: ['GET'])]
    public function __invoke(Request $requete): Response
    {
        $this->droit->exigerVoir();
        $parametre = static fn(string $nom): ?string => $requete->query->has($nom) ? $requete->query->getString($nom) : null;
        $erreurFiltre = null;
        try {
            $filtres = FiltresProjets::depuis($parametre('sante'), $parametre('type'), $parametre('client'), $parametre('chefProjet'));
        } catch (\InvalidArgumentException $erreur) {
            // Un lien enregistré peut viser un client disparu : la page s'affiche sans filtre et le dit (l'API garde sa 422).
            $erreurFiltre = FiltreInconnu::pourEcran($erreur);
            $filtres = FiltresProjets::depuis(null, null, null, null);
        }
        $tri = ColonneProjets::depuis($parametre('tri'));
        // Sans ordre demandé, chaque colonne part du plus grand (le pire pour la dérive), sauf le nom, de A à Z.
        $ordre = $parametre('ordre');
        $descendant = null === $ordre || '' === $ordre ? ColonneProjets::Nom !== $tri : 'desc' === $ordre;

        return new Response($this->twig->render('dashboard/projets.html.twig', [
            'vue' => new DashboardProjetsVue(($this->dashboard)(new ConsulterDashboardProjets($filtres, $tri, $descendant))),
            'clients' => $this->dashboard->clients(),
            'chefs' => $this->dashboard->chefsDeProjet(),
            'types' => FiltresProjets::TYPES,
            'erreurFiltre' => $erreurFiltre,
        ]));
    }
}
