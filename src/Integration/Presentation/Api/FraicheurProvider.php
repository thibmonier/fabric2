<?php

declare(strict_types=1);

// Story: US-023

namespace App\Integration\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Shared\Application\FraicheurSources;

/** @implements ProviderInterface<FraicheurApi> */
final readonly class FraicheurProvider implements ProviderInterface
{
    public function __construct(private FraicheurSources $fraicheur) {}

    /** @return list<FraicheurApi> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(FraicheurApi::depuis(...), $this->fraicheur->parSource());
    }
}
