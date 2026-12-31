<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\Besoin\SupprimerBesoin;
use App\Projet\Application\Besoin\SupprimerBesoinHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\BesoinInconnu;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProcessorInterface<null, null> */
final readonly class SupprimerBesoinProcessor implements ProcessorInterface
{
    public function __construct(private DroitProjets $droit, private VoirProjetHandler $voir, private SupprimerBesoinHandler $supprimer) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $projetId = \is_string($uriVariables['projetId'] ?? null) ? $uriVariables['projetId'] : '';
        $besoinId = \is_string($uriVariables['besoinId'] ?? null) ? $uriVariables['besoinId'] : '';
        try {
            $this->droit->exigerDeclarerBesoin(($this->voir)($projetId));
            ($this->supprimer)(new SupprimerBesoin($projetId, $besoinId));
        } catch (ProjetInconnu|BesoinInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }

        return null;
    }
}
