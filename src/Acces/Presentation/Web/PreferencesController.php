<?php

declare(strict_types=1);

// Story: US-021, US-022

namespace App\Acces\Presentation\Web;

use App\Acces\Application\DefinirTheme;
use App\Acces\Application\DefinirThemeGraphiques;
use App\Acces\Application\DefinirThemeGraphiquesHandler;
use App\Acces\Application\DefinirThemeHandler;
use App\Acces\Application\UtilisateurCourant;
use App\Acces\Domain\ThemeInconnu;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/** Sélecteur de thème de la navigation : même handler que l'API (PUT /api/v1/moi/preferences). */
#[AsController]
final readonly class PreferencesController
{
    public const string JETON_CSRF = 'theme';

    public function __construct(
        private UtilisateurCourant $utilisateurCourant,
        private DefinirThemeHandler $definirTheme,
        private DefinirThemeGraphiquesHandler $definirThemeGraphiques,
        private CsrfTokenManagerInterface $jetons,
    ) {}

    #[Route('/preferences/theme', name: 'preferences_theme', methods: ['POST'])]
    public function theme(Request $requete): RedirectResponse
    {
        $utilisateur = $this->utilisateurCourant->obtenir() ?? throw new AccessDeniedException();
        if (!$this->jetons->isTokenValid(new CsrfToken(self::JETON_CSRF, $requete->request->getString('_csrf_token')))) {
            throw new AccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            ($this->definirTheme)(new DefinirTheme($utilisateur->code, $requete->request->getString('theme')));
        } catch (ThemeInconnu $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }

        return new RedirectResponse($this->retour($requete->request->getString('retour')));
    }

    /** Option « graphiques sombres » : même handler que l'API (PUT /api/v1/moi/preferences), même jeton CSRF que le thème. */
    #[Route('/preferences/graphiques', name: 'preferences_graphiques', methods: ['POST'])]
    public function graphiques(Request $requete): RedirectResponse
    {
        $utilisateur = $this->utilisateurCourant->obtenir() ?? throw new AccessDeniedException();
        if (!$this->jetons->isTokenValid(new CsrfToken(self::JETON_CSRF, $requete->request->getString('_csrf_token')))) {
            throw new AccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            ($this->definirThemeGraphiques)(new DefinirThemeGraphiques($utilisateur->code, $requete->request->getString('theme_graphiques')));
        } catch (ThemeInconnu $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }

        return new RedirectResponse($this->retour($requete->request->getString('retour')));
    }

    /** Uniquement un chemin du site : jamais d'URL absolue ni « //hôte » (redirection ouverte). */
    private function retour(string $chemin): string
    {
        $local = str_starts_with($chemin, '/') && !str_starts_with($chemin, '//') && !str_contains($chemin, '\\');

        return $local ? $chemin : '/accueil';
    }
}
