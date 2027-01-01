<?php

declare(strict_types=1);

// Story: US-056

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Projet\Application\ControlerAlertes\EtatControleAlertesHandler;
use App\Projet\Presentation\DroitProjets;

/** @implements ProviderInterface<ControleAlertesApi> */
final readonly class ControleAlertesProvider implements ProviderInterface
{
    public function __construct(private DroitProjets $droit, private EtatControleAlertesHandler $etat) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ControleAlertesApi
    {
        $this->droit->exigerVoirControleAlertes();

        return ControleAlertesApi::depuis(($this->etat)());
    }
}
