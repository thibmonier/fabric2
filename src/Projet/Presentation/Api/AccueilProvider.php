<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Projet\Application\Accueil\SyntheseProjetsHandler;
use App\Projet\Application\Alertes\AlertesPrioritairesHandler;
use App\Projet\Presentation\DroitProjets;

/** @implements ProviderInterface<AccueilApi> */
final readonly class AccueilProvider implements ProviderInterface
{
    public function __construct(private DroitProjets $droit, private SyntheseProjetsHandler $synthese, private AlertesPrioritairesHandler $alertes) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AccueilApi
    {
        $this->droit->exigerListe();
        $alertes = ($this->alertes)();

        return new AccueilApi(
            ($this->synthese)()->agregats->projets,
            ['total' => $alertes->total, 'alertes' => array_map(AlerteApi::depuis(...), $alertes->alertes)],
        );
    }
}
