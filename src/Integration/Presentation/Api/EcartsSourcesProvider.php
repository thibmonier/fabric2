<?php

declare(strict_types=1);

// Story: US-069

namespace App\Integration\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Integration\Application\ConsulterEcartsSources\ConsulterEcartsSources;
use App\Integration\Application\ConsulterEcartsSources\ConsulterEcartsSourcesHandler;
use App\Integration\Presentation\DroitEcarts;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProviderInterface<EcartsSourcesApi> */
final readonly class EcartsSourcesProvider implements ProviderInterface
{
    public function __construct(private DroitEcarts $droit, private ConsulterEcartsSourcesHandler $handler) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): EcartsSourcesApi
    {
        $this->droit->exiger();
        $requete = $context['request'] ?? null;
        $parametre = static fn(string $nom): ?string => $requete instanceof Request && $requete->query->has($nom) ? $requete->query->getString($nom) : null;

        try {
            return EcartsSourcesApi::depuis(($this->handler)(new ConsulterEcartsSources($parametre('projet'), $parametre('semaine'))));
        } catch (\InvalidArgumentException $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }
    }
}
