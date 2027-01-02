<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Projet\Application\ListerPointsHebdo\ListerPointsHebdoHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProviderInterface<PointHebdoApi> */
final readonly class PointHebdoProvider implements ProviderInterface
{
    public function __construct(private DroitProjets $droit, private VoirProjetHandler $voir, private ListerPointsHebdoHandler $lister) {}

    /** @return list<PointHebdoApi> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $id = $uriVariables['projetId'] ?? null;
        try {
            $projet = ($this->voir)(\is_string($id) ? $id : '');
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->droit->exigerVoirOuIgnorer($projet);

        return array_map(PointHebdoApi::depuis(...), ($this->lister)($projet->id));
    }
}
