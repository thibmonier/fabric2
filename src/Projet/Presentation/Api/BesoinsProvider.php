<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Projet\Application\Besoin\BesoinsDuProjetHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProviderInterface<BesoinApi> */
final readonly class BesoinsProvider implements ProviderInterface
{
    public function __construct(private DroitProjets $droit, private VoirProjetHandler $voir, private BesoinsDuProjetHandler $besoins) {}

    /** @return list<BesoinApi> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $projetId = \is_string($uriVariables['projetId'] ?? null) ? $uriVariables['projetId'] : '';
        try {
            $this->droit->exigerVoirOuIgnorer(($this->voir)($projetId));
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }

        return array_map(BesoinApi::depuisVue(...), ($this->besoins)($projetId)->besoins);
    }
}
