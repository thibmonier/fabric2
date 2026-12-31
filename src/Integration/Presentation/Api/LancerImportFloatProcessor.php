<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Integration\Application\ConsulterImportHandler;
use App\Integration\Application\LancerImportFloat;
use App\Integration\Application\LancerImportFloatHandler;
use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\SourceInconnue;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<null, ImportApi> */
final readonly class LancerImportFloatProcessor implements ProcessorInterface
{
    public function __construct(private DroitImporter $droit, private LancerImportFloatHandler $lancer, private ConsulterImportHandler $consulter) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ImportApi
    {
        $this->droit->exiger();
        try {
            $id = ($this->lancer)(new LancerImportFloat());
        } catch (ImportEnCours $erreur) {
            throw new ConflictHttpException($erreur->getMessage(), $erreur);
        } catch (SourceInconnue $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }

        return ImportApi::depuis(($this->consulter)($id));
    }
}
