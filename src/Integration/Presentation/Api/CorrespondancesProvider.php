<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Integration\Application\ListerCorrespondancesHandler;

/** @implements ProviderInterface<CorrespondanceApi> */
final readonly class CorrespondancesProvider implements ProviderInterface
{
    public function __construct(private DroitImporter $droit, private ListerCorrespondancesHandler $lister) {}

    /** @return list<CorrespondanceApi> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $this->droit->exiger();

        return array_map(CorrespondanceApi::depuis(...), ($this->lister)());
    }
}
