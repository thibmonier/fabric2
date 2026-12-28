<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Integration\Application\ListerAnomaliesHandler;
use App\Integration\Domain\ImportInconnu;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProviderInterface<AnomalieApi> */
final readonly class AnomaliesProvider implements ProviderInterface
{
    public function __construct(private DroitImporter $droit, private ListerAnomaliesHandler $lister) {}

    /** @return list<AnomalieApi> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $this->droit->exiger();
        $id = $uriVariables['importId'] ?? null;

        try {
            return array_map(AnomalieApi::depuis(...), ($this->lister)(\is_string($id) ? $id : ''));
        } catch (ImportInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
    }
}
