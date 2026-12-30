<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Presentation;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Limite le débit des dépôts de fichier (écran et API) : chaque dépôt déclenche un traitement asynchrone coûteux.
 * shortcut: compteur par adresse IP dans le cache de l'instance (TRUSTED_PROXIES requis derrière un proxy), à lier à l'utilisateur et à partager si l'application passe à plusieurs instances.
 */
final readonly class LimiteDepot
{
    public function __construct(
        #[Autowire(service: 'limiter.depot_import')]
        private RateLimiterFactoryInterface $limiteur,
    ) {}

    /** @throws TooManyRequestsHttpException */
    public function exiger(Request $requete): void
    {
        $limite = $this->limiteur->create($requete->getClientIp() ?? 'inconnue')->consume();
        if (!$limite->isAccepted()) {
            $attente = max(1, $limite->getRetryAfter()->getTimestamp() - time());
            throw new TooManyRequestsHttpException($attente, 'Trop de dépôts de fichiers : patientez avant de recommencer.');
        }
    }
}
