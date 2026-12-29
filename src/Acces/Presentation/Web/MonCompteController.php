<?php

declare(strict_types=1);

// Story: US-037

namespace App\Acces\Presentation\Web;

use App\Acces\Application\ThemeCourantHandler;
use App\Acces\Application\ThemeGraphiquesCourantHandler;
use App\Acces\Application\UtilisateurCourant;
use App\Acces\Domain\Theme;
use App\Acces\Presentation\Api\Moi;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Twig\Environment;

/**
 * Mon compte : même source que GET /api/v1/moi (Moi), en lecture seule. Pas de mot de passe ni d'e-mail :
 * les profils sont simulés, la gestion des identifiants viendra avec le fournisseur d'identité.
 */
#[AsController]
final readonly class MonCompteController
{
    public function __construct(
        private Environment $twig,
        private UtilisateurCourant $utilisateurCourant,
        private ThemeCourantHandler $themeCourant,
        private ThemeGraphiquesCourantHandler $themeGraphiques,
    ) {}

    #[Route('/mon-compte', name: 'mon_compte', methods: ['GET'])]
    public function __invoke(): Response
    {
        $utilisateur = $this->utilisateurCourant->obtenir() ?? throw new AccessDeniedException();
        $theme = ($this->themeCourant)();

        return new Response($this->twig->render('acces/mon_compte.html.twig', [
            'moi' => Moi::depuis($utilisateur, $theme, ($this->themeGraphiques)()),
            'libelleTheme' => Theme::Clair === $theme ? 'Clair' : 'Sombre',
        ]));
    }
}
