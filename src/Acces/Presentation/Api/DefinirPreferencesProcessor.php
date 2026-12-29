<?php

declare(strict_types=1);

// Story: US-021, US-022

namespace App\Acces\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Acces\Application\DefinirTheme;
use App\Acces\Application\DefinirThemeGraphiques;
use App\Acces\Application\DefinirThemeGraphiquesHandler;
use App\Acces\Application\DefinirThemeHandler;
use App\Acces\Application\ThemeCourantHandler;
use App\Acces\Application\ThemeGraphiquesCourantHandler;
use App\Acces\Application\UtilisateurCourant;
use App\Acces\Domain\Theme;
use App\Acces\Domain\ThemeInconnu;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/** @implements ProcessorInterface<null, Preferences> */
final readonly class DefinirPreferencesProcessor implements ProcessorInterface
{
    public function __construct(
        private UtilisateurCourant $utilisateurCourant,
        private DefinirThemeHandler $definirTheme,
        private DefinirThemeGraphiquesHandler $definirThemeGraphiques,
        private ThemeCourantHandler $themeCourant,
        private ThemeGraphiquesCourantHandler $themeGraphiques,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Preferences
    {
        $utilisateur = $this->utilisateurCourant->obtenir() ?? throw new AccessDeniedException();
        $corps = $this->corps($context['request'] ?? null);
        $theme = $this->texte($corps, 'theme');
        $themeGraphiques = $this->texte($corps, 'theme_graphiques');
        if (null === $theme && null === $themeGraphiques) {
            throw new UnprocessableEntityHttpException('Au moins un champ est attendu : « theme » ou « theme_graphiques ».');
        }

        try {
            // Tout est validé avant la première écriture : un choix invalide ne laisse jamais l'autre à moitié appliqué.
            null === $theme || Theme::depuis($theme);
            null === $themeGraphiques || Theme::depuis($themeGraphiques);
            null === $theme || ($this->definirTheme)(new DefinirTheme($utilisateur->code, $theme));
            null === $themeGraphiques || ($this->definirThemeGraphiques)(new DefinirThemeGraphiques($utilisateur->code, $themeGraphiques));
        } catch (ThemeInconnu $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }

        return new Preferences(($this->themeCourant)()->value, ($this->themeGraphiques)()->value);
    }

    /** @return array<mixed> */
    private function corps(mixed $requete): array
    {
        if (!$requete instanceof Request) {
            throw new BadRequestHttpException('Requête JSON attendue.');
        }

        try {
            return $requete->toArray();
        } catch (\Throwable $erreur) {
            throw new UnprocessableEntityHttpException('Corps JSON invalide.', $erreur);
        }
    }

    /** @param array<mixed> $corps */
    private function texte(array $corps, string $champ): ?string
    {
        $valeur = $corps[$champ] ?? null;
        if (null !== $valeur && !\is_string($valeur)) {
            throw new UnprocessableEntityHttpException(\sprintf('Le champ « %s » doit être un texte.', $champ));
        }

        return $valeur;
    }
}
