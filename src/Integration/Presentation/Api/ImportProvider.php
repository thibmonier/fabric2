<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Integration\Application\ConsulterImportHandler;
use App\Integration\Domain\ImportInconnu;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProviderInterface<ImportApi> */
final readonly class ImportProvider implements ProviderInterface
{
    public function __construct(private DroitImporter $droit, private ConsulterImportHandler $consulter) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ImportApi
    {
        $this->droit->exiger();
        $id = $uriVariables['id'] ?? null;

        try {
            return ImportApi::depuis(($this->consulter)(\is_string($id) ? $id : ''));
        } catch (ImportInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
    }
}
