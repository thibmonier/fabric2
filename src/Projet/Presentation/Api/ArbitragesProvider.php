<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Projet\Application\Arbitrage\ArbitragesDuProjetHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProviderInterface<ArbitrageApi> */
final readonly class ArbitragesProvider implements ProviderInterface
{
    public function __construct(private DroitProjets $droit, private VoirProjetHandler $voir, private ArbitragesDuProjetHandler $arbitrages) {}

    /** @return list<ArbitrageApi> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $projetId = \is_string($uriVariables['projetId'] ?? null) ? $uriVariables['projetId'] : '';
        try {
            $this->droit->exigerVoirOuIgnorer(($this->voir)($projetId));
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }

        return array_map(ArbitrageApi::depuisVue(...), ($this->arbitrages)($projetId));
    }
}
