<?php

declare(strict_types=1);

// Story: US-069

namespace App\Integration\Presentation\Web;

use App\Integration\Application\ConsulterEcartsSources\ConsulterEcartsSources;
use App\Integration\Application\ConsulterEcartsSources\ConsulterEcartsSourcesHandler;
use App\Integration\Presentation\DroitEcarts;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/** Écran « Écarts entre sources » : mêmes handler et droit (EcartsSourcesVoter, 404 sinon) que l'API. Les filtres vivent dans l'adresse ; aucune règle métier ici. */
#[AsController]
final readonly class EcartsSourcesController
{
    public function __construct(private Environment $twig, private DroitEcarts $droit, private ConsulterEcartsSourcesHandler $ecarts) {}

    // Priorité : `/imports/{id}` (suivi d'un import) reconnaîtrait « ecarts » avant ce chemin plus précis.
    #[Route('/imports/ecarts', name: 'ecarts_sources', methods: ['GET'], priority: 10)]
    public function __invoke(Request $requete): Response
    {
        $this->droit->exiger();
        $parametre = static fn(string $nom): ?string => $requete->query->has($nom) && '' !== $requete->query->getString($nom) ? $requete->query->getString($nom) : null;
        $erreur = null;
        try {
            $vue = ($this->ecarts)(new ConsulterEcartsSources($parametre('projet'), $parametre('semaine')));
        } catch (\InvalidArgumentException $e) {
            // Un lien enregistré peut viser une semaine sortie de la fenêtre : la page s'affiche sans filtre et le dit (l'API garde sa 422).
            $erreur = $e->getMessage();
            $vue = ($this->ecarts)(new ConsulterEcartsSources());
        }

        return new Response($this->twig->render('imports/ecarts.html.twig', ['ecarts' => $vue, 'projet' => $parametre('projet'), 'semaine' => $parametre('semaine'), 'erreur' => $erreur]));
    }
}
