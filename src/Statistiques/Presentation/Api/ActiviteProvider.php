<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Statistiques\Application\ActiviteQuatreSemaines\ConsulterActiviteHandler;
use App\Statistiques\Presentation\DroitActivite;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProviderInterface<ActiviteApi> */
final readonly class ActiviteProvider implements ProviderInterface
{
    public function __construct(private DroitActivite $droit, private ConsulterActiviteHandler $activite) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ActiviteApi
    {
        $this->droit->exigerVoir();

        try {
            return ActiviteApi::depuis(($this->activite)($this->semaines($context['request'] ?? null)));
        } catch (\InvalidArgumentException $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }
    }

    private function semaines(mixed $requete): int
    {
        $valeur = $requete instanceof Request ? $requete->query->get('semaines') : null;
        if (null === $valeur) {
            return ConsulterActiviteHandler::SEMAINES;
        }

        return 1 === preg_match('/^\d{1,3}$/', $valeur) ? (int) $valeur : throw new UnprocessableEntityHttpException('Le paramètre « semaines » est un entier de 1 à 12.');
    }
}
