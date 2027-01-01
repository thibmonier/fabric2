<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\Risques\CloreRisque;
use App\Projet\Application\Risques\CloreRisqueHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Domain\RisqueInconnu;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProcessorInterface<null, null> */
final readonly class CloreRisqueProcessor implements ProcessorInterface
{
    public function __construct(private DroitProjets $droit, private VoirProjetHandler $voir, private CloreRisqueHandler $clore) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $projetId = \is_string($uriVariables['projetId'] ?? null) ? $uriVariables['projetId'] : '';
        $risqueId = \is_string($uriVariables['risqueId'] ?? null) ? $uriVariables['risqueId'] : '';
        try {
            $this->droit->exigerGererRisques(($this->voir)($projetId));
            ($this->clore)(new CloreRisque($projetId, $risqueId));
        } catch (ProjetInconnu|RisqueInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }

        return null;
    }
}
