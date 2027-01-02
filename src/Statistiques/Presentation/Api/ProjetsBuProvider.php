<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Statistiques\Application\ConsulterDashboardProjets\ConsulterDashboardProjets;
use App\Statistiques\Application\ConsulterDashboardProjets\ConsulterDashboardProjetsHandler;
use App\Statistiques\Domain\FiltresProjets;
use App\Statistiques\Presentation\DroitProjetsBu;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProviderInterface<ProjetsBuApi> */
final readonly class ProjetsBuProvider implements ProviderInterface
{
    public function __construct(private DroitProjetsBu $droit, private ConsulterDashboardProjetsHandler $handler) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ProjetsBuApi
    {
        $this->droit->exigerVoir();
        $requete = $context['request'] ?? null;
        $parametre = static fn(string $nom): ?string => $requete instanceof Request && $requete->query->has($nom) ? $requete->query->getString($nom) : null;

        try {
            return ProjetsBuApi::depuis(($this->handler)(new ConsulterDashboardProjets(FiltresProjets::depuis($parametre('sante'), $parametre('type'), $parametre('client'), $parametre('chefProjet')))));
        } catch (\InvalidArgumentException $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }
    }
}
