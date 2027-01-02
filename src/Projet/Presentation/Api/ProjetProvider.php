<?php

declare(strict_types=1);

// Story: US-003, US-031

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Projet\Application\ListerProjets\ListerProjetsHandler;
use App\Projet\Application\SanteProjet\SanteDuProjetHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProviderInterface<ProjetApi> */
final readonly class ProjetProvider implements ProviderInterface
{
    public function __construct(private DroitProjets $droit, private ListerProjetsHandler $lister, private VoirProjetHandler $voir, private SanteDuProjetHandler $sante) {}

    /** @return list<ProjetApi>|ProjetApi */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array|ProjetApi
    {
        if ($operation instanceof CollectionOperationInterface) {
            $this->droit->exigerListe();

            return array_map(ProjetApi::depuisListe(...), ($this->lister)());
        }

        $id = $uriVariables['id'] ?? null;
        try {
            $projet = ($this->voir)(\is_string($id) ? $id : '');
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->droit->exigerVoirOuIgnorer($projet);

        return ProjetApi::depuis($projet, ($this->sante)($projet->id));
    }
}
