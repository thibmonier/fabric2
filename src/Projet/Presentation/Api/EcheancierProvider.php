<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use App\Projet\Presentation\EcheancierProjet;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProviderInterface<EcheancierApi> */
final readonly class EcheancierProvider implements ProviderInterface
{
    public function __construct(private DroitProjets $droit, private VoirProjetHandler $voir, private EcheancierProjet $echeancier) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): EcheancierApi
    {
        $id = $uriVariables['id'] ?? null;
        try {
            $projet = ($this->voir)(\is_string($id) ? $id : '');
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->droit->exigerVoirOuIgnorer($projet);

        return EcheancierApi::depuis($projet->id, ($this->echeancier)($projet));
    }
}
