<?php

declare(strict_types=1);

// Story: US-021

namespace App\Acces\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Acces\Application\DefinirTheme;
use App\Acces\Application\DefinirThemeHandler;
use App\Acces\Application\UtilisateurCourant;
use App\Acces\Domain\ThemeInconnu;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/** @implements ProcessorInterface<null, Preferences> */
final readonly class DefinirPreferencesProcessor implements ProcessorInterface
{
    public function __construct(private UtilisateurCourant $utilisateurCourant, private DefinirThemeHandler $definirTheme) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Preferences
    {
        $utilisateur = $this->utilisateurCourant->obtenir() ?? throw new AccessDeniedException();

        try {
            $theme = ($this->definirTheme)(new DefinirTheme($utilisateur->code, $this->theme($context['request'] ?? null)));
        } catch (ThemeInconnu $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }

        return new Preferences($theme->value);
    }

    private function theme(mixed $requete): string
    {
        if (!$requete instanceof Request) {
            throw new BadRequestHttpException('Requête JSON attendue.');
        }

        try {
            $theme = $requete->toArray()['theme'] ?? null;
        } catch (\Throwable $erreur) {
            throw new UnprocessableEntityHttpException('Corps JSON invalide.', $erreur);
        }

        return \is_string($theme) ? $theme : throw new UnprocessableEntityHttpException('Le champ « theme » est obligatoire (texte).');
    }
}
