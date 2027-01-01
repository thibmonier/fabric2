<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Statistiques\Application\ConsulterFinance\ConsulterFinance;
use App\Statistiques\Application\ConsulterFinance\ConsulterFinanceHandler;
use App\Statistiques\Domain\FiltresFinance;
use App\Statistiques\Presentation\DroitFinance;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProviderInterface<FinanceApi> */
final readonly class FinanceProvider implements ProviderInterface
{
    public function __construct(private DroitFinance $droit, private ConsulterFinanceHandler $handler) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): FinanceApi
    {
        $this->droit->exigerVoir();
        $requete = $context['request'] ?? null;
        $parametre = static fn(string $nom): ?string => $requete instanceof Request && $requete->query->has($nom) ? $requete->query->getString($nom) : null;

        try {
            return FinanceApi::depuis(($this->handler)(new ConsulterFinance(FiltresFinance::depuis($parametre('periode'), $parametre('client'), $parametre('type'), $parametre('chefProjet')))));
        } catch (\InvalidArgumentException $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }
    }
}
