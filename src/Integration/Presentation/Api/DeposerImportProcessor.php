<?php

declare(strict_types=1);

// Story: US-002, US-005

namespace App\Integration\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Integration\Application\ConsulterImportHandler;
use App\Integration\Application\DeposerFichierHandler;
use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\SourceInconnue;
use App\Integration\Presentation\LimiteDepot;
use App\Integration\Presentation\RequeteDepot;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<null, ImportApi> */
final readonly class DeposerImportProcessor implements ProcessorInterface
{
    public function __construct(
        private DroitImporter $droit,
        private RequeteDepot $depot,
        private LimiteDepot $limite,
        private DeposerFichierHandler $deposer,
        private ConsulterImportHandler $consulter,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ImportApi
    {
        $this->droit->exiger();
        $requete = $context['request'] ?? null;
        if (!$requete instanceof Request) {
            throw new BadRequestHttpException('Requête multipart attendue.');
        }

        $this->limite->exiger($requete);
        try {
            $id = ($this->deposer)($this->depot->commande($requete));
        } catch (FichierInvalide|SourceInconnue $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        } catch (ImportEnCours $erreur) {
            throw new ConflictHttpException($erreur->getMessage(), $erreur);
        }

        return ImportApi::depuis(($this->consulter)($id));
    }
}
