<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Statistiques\Application\ConsulterRessources\ConsulterRessourcesHandler;
use App\Statistiques\Presentation\DroitStaffingBu;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProviderInterface<RessourcesApi> */
final readonly class RessourcesProvider implements ProviderInterface
{
    public function __construct(private DroitStaffingBu $droit, private ConsulterRessourcesHandler $ressources) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): RessourcesApi
    {
        $this->droit->exigerVoir();
        $requete = $context['request'] ?? null;
        $horizon = $requete instanceof Request ? $requete->query->get('horizon') : null;
        $profil = $requete instanceof Request ? $requete->query->get('profil') : null;
        $client = $requete instanceof Request ? $requete->query->get('client') : null;
        $type = $requete instanceof Request ? $requete->query->get('type') : null;

        try {
            return RessourcesApi::depuis(($this->ressources)(null === $horizon ? null : (string) $horizon, null === $profil ? null : (string) $profil, null === $client ? null : (string) $client, null === $type ? null : (string) $type));
        } catch (\InvalidArgumentException $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }
    }
}
