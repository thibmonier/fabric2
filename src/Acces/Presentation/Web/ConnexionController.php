<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Presentation\Web;

use App\Acces\Application\ListerProfilsProposesHandler;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Twig\Environment;

/**
 * Page de choix du profil de démonstration. Sa route n'existe qu'en dev, demo et test (config/routes/connexion.yaml).
 * Le formulaire est traité par ProfilSimuleAuthenticator avant d'arriver ici.
 */
#[AsController]
final readonly class ConnexionController
{
    public function __construct(
        private ListerProfilsProposesHandler $profils,
        private Environment $twig,
        #[Autowire('%app.profil_simule_actif%')]
        private bool $actif,
    ) {}

    public function __invoke(Request $request): Response
    {
        // Garde-fou : la route est déjà absente en production.
        if (!$this->actif) {
            throw new NotFoundHttpException();
        }

        return new Response($this->twig->render('acces/connexion.html.twig', [
            'profils' => ($this->profils)(),
            'erreur' => $request->query->has('erreur'),
            // Sans session, pas de préférence enregistrée : le thème de la page de connexion se choisit par le lien (?theme=), clair par défaut.
            'theme' => 'sombre' === $request->query->getString('theme') ? 'sombre' : 'clair',
        ]));
    }
}
